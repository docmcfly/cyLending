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

namespace Cylancer\CyLending\Tests\Unit\Domain\Model;

use Cylancer\CyLending\Domain\Model\ValidationResults;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ValidationResultsTest extends TestCase
{
    #[Test]
    public function emptyResultIsOkay(): void
    {
        self::assertTrue((new ValidationResults())->isOkay());
    }

    #[Test]
    public function errorBlocksAndKeyPrefixIsFound(): void
    {
        $r = new ValidationResults();
        $r->addError('until.isEmpty');
        self::assertFalse($r->isOkay());
        self::assertTrue($r->hasError('until'));
        self::assertTrue($r->hasError('until.isEmpty'));
        self::assertFalse($r->hasError('from'));
    }

    #[Test]
    public function warningNeedsConfirmationById(): void
    {
        $r = new ValidationResults();
        $r->addWarning('existsOverlapsAvailabilityRequests');
        self::assertFalse($r->isOkay());
        $r->setConfirmedWarnings(['existsOverlapsAvailabilityRequests']);
        self::assertTrue($r->isOkay());
    }

    #[Test]
    public function confirmationAfterAddingMarksTheWarnings(): void
    {
        $r = new ValidationResults();
        $r->addWarning('a.b');
        self::assertFalse($r->getWarnings()['warning.a.b']['isConfirmed']);
        $r->setConfirmedWarnings(['a']);
        self::assertTrue($r->getWarnings()['warning.a.b']['isConfirmed']);
    }

    #[Test]
    public function listMethodsAddEveryKey(): void
    {
        $r = new ValidationResults();
        $r->addInfos(['i.one', 'i.two']);
        $r->addErrors(['e.one']);
        $r->addWarnings(['w.one']);
        self::assertCount(2, $r->getInfos());
        self::assertCount(1, $r->getErrors());
        self::assertCount(1, $r->getWarnings());
    }

    #[Test]
    public function clearRemovesEverything(): void
    {
        $r = new ValidationResults();
        $r->addError('x');
        $r->addWarning('y');
        $r->clear();
        self::assertTrue($r->isOkay());
        self::assertSame([], $r->getWarnings());
    }
}
