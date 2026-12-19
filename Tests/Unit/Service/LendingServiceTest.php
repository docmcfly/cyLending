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
use Cylancer\CyLending\Domain\Repository\LendingObjectRepository;
use Cylancer\CyLending\Domain\Repository\LendingRepository;
use Cylancer\CyLending\Service\FrontendUserService;
use Cylancer\CyLending\Service\LendingService;
use Cylancer\CyLending\Service\SendService;
use Cylancer\CyLending\Service\ValidationService;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;

#[AllowMockObjectsWithoutExpectations]
class LendingServiceTest extends TestCase
{
    private LendingRepository&MockObject $repository;
    private LendingService $subject;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(LendingRepository::class);
        $this->subject = new LendingService(
            $this->repository,
            $this->createMock(LendingObjectRepository::class),
            $this->createMock(FrontendUserService::class),
            $this->createMock(ValidationService::class),
            $this->createMock(PersistenceManager::class),
            $this->createMock(SendService::class),
        );
    }

    private function lending(string $from, string $until, int $quantity = 1): Lending
    {
        $l = new Lending();
        $l->setFrom($from);
        $l->setUntil($until);
        $l->setQuantity($quantity);
        return $l;
    }

    #[Test]
    public function takenOverbookableObjectIsStillAvailable(): void
    {
        $this->repository->method('getOverlapsAvailabilityRequests')->willReturn([
            $this->lending('2030-01-01 10:00:00', '2030-01-01 13:00:00'),
        ]);
        $object = new LendingObject();
        $object->setQuantity(1);
        $object->setAllowOverbooking(true);
        self::assertSame(1, $this->subject->getAvailableQuantity(new Lending(), $object));
    }

    #[Test]
    public function highPriorityDisplacesTheOtherPriorityAndTheRestOnlyIfNeeded(): void
    {
        $first = $this->lending('2030-01-01 10:00:00', '2030-01-01 13:00:00', 3);
        $second = $this->lending('2030-01-01 10:00:00', '2030-01-01 13:00:00', 3);
        $important = $this->lending('2030-01-01 10:00:00', '2030-01-01 13:00:00', 1);
        $important->setHighPriority(true);
        $this->repository->method('getOverlapsAvailabilityRequests')->willReturn([$first, $second, $important]);

        $object = new LendingObject();
        $object->setQuantity(10);
        $request = $this->lending('2030-01-01 10:00:00', '2030-01-01 13:00:00', 3);
        $request->setObject($object);
        self::assertSame([], $this->subject->getLendingsToDisplace($request), 'no high priority');

        $request->setHighPriority(true);
        self::assertSame(10, $this->subject->getAvailableQuantity($request, $object));
        self::assertSame([$important], $this->subject->getLendingsToDisplace($request), 'there can be only one');

        $request->setQuantity(6);
        self::assertSame([$important, $first, $second], $this->subject->getLendingsToDisplace($request));
    }

    #[Test]
    public function maximumOfNoLendingsIsZero(): void
    {
        self::assertSame(0, $this->subject->calculateMaximum([]));
    }

    #[Test]
    public function maximumOfSequentialLendingsIsTheLargest(): void
    {
        $max = $this->subject->calculateMaximum([
            $this->lending('2030-01-01 10:00:00', '2030-01-01 12:00:00', 2),
            $this->lending('2030-01-01 12:00:00', '2030-01-01 14:00:00', 3),
        ]);
        self::assertSame(3, $max);
    }

    #[Test]
    public function maximumOfOverlappingLendingsIsTheSum(): void
    {
        $max = $this->subject->calculateMaximum([
            $this->lending('2030-01-01 10:00:00', '2030-01-01 13:00:00', 2),
            $this->lending('2030-01-01 12:00:00', '2030-01-01 14:00:00', 1),
        ]);
        self::assertSame(3, $max);
    }

    #[Test]
    public function availableQuantityIsQuantityMinusBookedMaximum(): void
    {
        $this->repository->method('getOverlapsAvailabilityRequests')->willReturn([
            $this->lending('2030-01-01 10:00:00', '2030-01-01 13:00:00', 2),
        ]);
        $object = new LendingObject();
        $object->setQuantity(5);
        self::assertSame(3, $this->subject->getAvailableQuantity($this->lending('2030-01-01 11:00:00', '2030-01-01 12:00:00'), $object));
    }

    #[Test]
    public function requestedQuantityUsesTheAvailabilityRequestState(): void
    {
        $this->repository->expects(self::once())
            ->method('getOverlapsAvailabilityRequests')
            ->with(self::anything(), LendingRepository::NO_LIMIT, Lending::STATE_AVAILABILITY_REQUEST)
            ->willReturn([$this->lending('2030-01-01 10:00:00', '2030-01-01 13:00:00', 4)]);
        self::assertSame(4, $this->subject->getRequestedQuantity($this->lending('2030-01-01 11:00:00', '2030-01-01 12:00:00')));
    }
}
