<?php

/**
 *
 * This file is part of the "lending" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2025-2026 C. Gogolin <service@cylancer.net>
 *
 */

namespace Cylancer\CyLending\Tests\Unit\Service;

use Cylancer\CyLending\Domain\Model\Lending;
use Cylancer\CyLending\Domain\Model\LendingObject;
use Cylancer\CyLending\Domain\Model\ValidationResults;
use Cylancer\CyLending\Domain\Repository\LendingRepository;
use Cylancer\CyLending\Service\FrontendUserService;
use Cylancer\CyLending\Service\LendingService;
use Cylancer\CyLending\Service\MiscService;
use Cylancer\CyLending\Service\ValidationService;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class ValidationServiceTest extends TestCase
{
    private LendingRepository&MockObject $repository;
    private LendingService&MockObject $lendingService;
    private ValidationService $subject;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(LendingRepository::class);
        $this->lendingService = $this->createMock(LendingService::class);
        $this->subject = new ValidationService(
            $this->createMock(FrontendUserService::class),
            $this->repository,
            $this->createMock(MiscService::class),
        );
        $this->subject->injectLendingService($this->lendingService);
    }

    private function object(int $quantity = 1, bool $overbooking = false): LendingObject
    {
        $o = new LendingObject();
        $o->setQuantity($quantity);
        $o->setAllowOverbooking($overbooking);
        return $o;
    }

    private function lending(?LendingObject $object, string $from = '+10 days', string $until = '+11 days'): Lending
    {
        $l = new Lending();
        $l->setObject($object);
        $l->setFrom(date('Y-m-d H:i:s', strtotime($from)));
        $l->setUntil(date('Y-m-d H:i:s', strtotime($until)));
        $l->setPurpose('Training');
        $l->setState(Lending::STATE_AVAILABILITY_REQUEST);
        return $l;
    }

    private function reserve(Lending $l, array $confirmed = []): ValidationResults
    {
        return $this->subject->validateReserve($l, $confirmed, ['reasonsForPreventionService' => '']);
    }

    public static function periods(): array
    {
        // from, until, warning on reservation, warning on approval
        return [
            'future' => ['+10 days', '+11 days', true, true],
            'until before from' => ['+12 days', '+11 days', false, false],
            'running' => ['-1 day', '+1 day', false, true],
            'past' => ['-3 days', '-2 days', false, false],
        ];
    }

    #[Test]
    #[DataProvider('periods')]
    public function hookIsOnlyAskedForPlausiblePeriods(string $from, string $until, bool $onReserve, bool $onApprove): void
    {
        $this->lendingService->method('getAvailableQuantity')->willReturn(1);
        $settings = [
            'reasonsForPreventionService' => ReasonsForPreventionStub::class,
            'reasonsForPreventionServiceStorageUids' => '1',
            'reasonsForPreventionServiceTitle' => '',
        ];

        $reserve = $this->subject->validateReserve($this->lending($this->object(), $from, $until), [], $settings);
        self::assertSame($onReserve, $reserve->hasWarning('reasonsForPrevention'));

        $approve = $this->subject->validateApprove($this->lending($this->object(), $from, $until), [], $settings);
        self::assertSame($onApprove, $approve->hasWarning('reasonsForPrevention'));
    }

    #[Test]
    public function noWarningsIfThereAreNotEnoughPieces(): void
    {
        $this->lendingService->method('getAvailableQuantity')->willReturn(0);
        $this->repository->method('existsOverlapsAvailabilityRequests')->willReturn(true);
        $settings = [
            'reasonsForPreventionService' => ReasonsForPreventionStub::class,
            'reasonsForPreventionServiceStorageUids' => '1',
            'reasonsForPreventionServiceTitle' => '',
        ];
        foreach (['validateReserve', 'validateApprove'] as $method) {
            $l = $this->lending($this->object(5));
            $l->setQuantity(4);
            $r = $this->subject->$method($l, [], $settings);
            self::assertTrue($r->hasError('quantity.notAvailable'), $method);
            self::assertFalse($r->hasWarnings(), $method);
        }
    }

    #[Test]
    public function noOverlapWarningIfEnoughPiecesAreFree(): void
    {
        $this->lendingService->method('getAvailableQuantity')->willReturn(5);
        $this->repository->method('existsOverlapsAvailabilityRequests')->willReturn(true);
        $l = $this->lending($this->object(10));
        $l->setQuantity(3);
        $r = $this->subject->validateApprove($l, [], ['reasonsForPreventionService' => '']);
        self::assertFalse($r->hasWarnings());
        self::assertTrue($r->isOkay());
    }

    #[Test]
    public function quantityZeroIsAnError(): void
    {
        $l = $this->lending($this->object(1, true));
        $l->setQuantity(0);
        self::assertTrue($this->reserve($l)->hasError('quantity.tooSmall'));
    }

    #[Test]
    public function freeSingleObjectIsOkay(): void
    {
        $this->lendingService->method('getAvailableQuantity')->willReturn(1);
        $r = $this->reserve($this->lending($this->object()));
        self::assertTrue($r->isOkay());
        self::assertFalse($r->hasWarnings());
    }

    #[Test]
    public function missingObjectGivesErrorNotException(): void
    {
        $l = $this->lending(null);
        $l->setHighPriority(true);
        $r = $this->reserve($l);
        self::assertTrue($r->hasError('object.isEmpty'));
        self::assertFalse($r->isOkay());
    }

    #[Test]
    public function overbookableSingleObjectWarnsAndNeedsConfirmation(): void
    {
        $this->repository->method('existsOverlapsAvailabilityRequests')->willReturn(true);
        $l = $this->lending($this->object(1, true));

        $r = $this->reserve($l);
        self::assertTrue($r->hasWarning('existsOverlapsAvailabilityRequests'));
        self::assertFalse($r->hasErrors());
        self::assertFalse($r->isOkay());

        $confirmed = $this->reserve($this->lending($this->object(1, true)), ['existsOverlapsAvailabilityRequests']);
        self::assertTrue($confirmed->isOkay());
    }

    #[Test]
    public function notOverbookableSingleObjectIsNotAvailableWhenTaken(): void
    {
        $this->lendingService->method('getAvailableQuantity')->willReturn(0);
        $r = $this->reserve($this->lending($this->object(1, false)));
        self::assertTrue($r->hasError('quantity.notAvailable'));
        self::assertFalse($r->hasWarnings());
    }

    #[Test]
    public function overbookingIsNeverOfferedForSeveralPieces(): void
    {
        // the flag is ignored if the quantity is not 1
        $this->lendingService->method('getAvailableQuantity')->willReturn(0);
        $r = $this->reserve($this->lending($this->object(3, true)));
        self::assertTrue($r->hasError('quantity.notAvailable'));
    }

    #[Test]
    public function fromInThePastIsAnError(): void
    {
        $this->lendingService->method('getAvailableQuantity')->willReturn(1);
        $r = $this->reserve($this->lending($this->object(), '-2 days', '+1 day'));
        self::assertTrue($r->hasError('from.isInThePast'));
    }

    #[Test]
    public function untilBeforeFromIsAnError(): void
    {
        $this->lendingService->method('getAvailableQuantity')->willReturn(1);
        $r = $this->reserve($this->lending($this->object(), '+12 days', '+11 days'));
        self::assertTrue($r->hasError('until.isBeforeFrom'));
    }

    #[Test]
    public function emptyPurposeIsAnError(): void
    {
        $this->lendingService->method('getAvailableQuantity')->willReturn(1);
        $l = $this->lending($this->object());
        $l->setPurpose('  ');
        self::assertTrue($this->reserve($l)->hasError('purpose.isEmpty'));
    }

    #[Test]
    public function highPriorityWithoutGroupIsNotPossible(): void
    {
        $this->lendingService->method('getAvailableQuantity')->willReturn(1);
        $l = $this->lending($this->object());
        $l->setHighPriority(true);
        self::assertTrue($this->reserve($l)->hasError('highPriorityNotPossible'));
    }

    #[Test]
    public function approvingAnEndedRequestIsRejected(): void
    {
        $this->lendingService->method('getAvailableQuantity')->willReturn(1);
        $l = $this->lending($this->object(), '-3 days', '-2 days');
        $r = $this->subject->validateApprove($l, [], ['reasonsForPreventionService' => '']);
        self::assertTrue($r->hasError('until.isInThePast'));
    }

    #[Test]
    public function approvingAFutureRequestIsAllowed(): void
    {
        $this->lendingService->method('getAvailableQuantity')->willReturn(1);
        $r = $this->subject->validateApprove($this->lending($this->object()), [], ['reasonsForPreventionService' => '']);
        self::assertFalse($r->hasError('until.isInThePast'));
        self::assertTrue($r->isOkay());
    }

    #[Test]
    public function approvingAnAlreadyProcessedRequestIsAnError(): void
    {
        $this->lendingService->method('getAvailableQuantity')->willReturn(1);
        $l = $this->lending($this->object());
        $l->setState(Lending::STATE_APPROVED);
        $r = $this->subject->validateApprove($l, [], ['reasonsForPreventionService' => '']);
        self::assertTrue($r->hasError('requestAlreadyBeenProcessed'));
    }
}

class ReasonsForPreventionStub
{
    public static function reasonsForPreventionAction(array $storageUids, \DateTime $from, \DateTime $until): array
    {
        return ['data' => [['description' => 'Exercise']]];
    }
}
