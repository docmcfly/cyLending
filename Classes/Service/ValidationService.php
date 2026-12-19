<?php
namespace Cylancer\CyLending\Service;

use Cylancer\CyLending\Domain\Model\Lending;
use Cylancer\CyLending\Domain\Model\LendingObject;
use Cylancer\CyLending\Domain\Model\ValidationResults;
use Cylancer\CyLending\Domain\Repository\LendingRepository;

use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;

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

class ValidationService implements SingletonInterface
{
    private const EXTENSION_NAME = 'cy_lending';

    private LendingService $lendingService;

    public function __construct(
        private readonly FrontendUserService $frontendUserService,
        private readonly LendingRepository $lendingRepository,
        private readonly MiscService $miscService,
    ) {
    }

    public function injectLendingService(LendingService $lendingService, ): void
    {
        $this->lendingService = $lendingService;
    }

    /**
     * @param \Cylancer\CyLending\Domain\Model\Lending $lending
     * @param string[] $confirmedWarnings
     * @param array $flexformSettings
     * @return ValidationResults
     */
    private function validate(
        Lending $lending,
        array $confirmedWarnings,
        array $flexformSettings,
        bool $fromMustBeInFuture = false,
    ): ValidationResults {

        /** @var ValidationResults $validationResults */
        $validationResults = $lending->getValidationResults();
        $validationResults->setConfirmedWarnings($confirmedWarnings);
        if ($lending->getObject() == null) {
            $validationResults->addError('object.isEmpty');
        }

        if ($lending->getHighPriority() && $lending->getObject() !== null) {
            if ($lending->getObject()->getHighPriorityGroup() == null) {
                $validationResults->addError('highPriorityNotPossible');

            } else if (!$this->frontendUserService->containsUser($lending->getObject()->getHighPriorityGroup(), $lending->getBorrower())) {
                $validationResults->addError('highPriorityNotPossible');
            }
        }

        $from = false;
        if ($lending->getFrom() == null || str_starts_with($lending->getFrom(), '1970-01-01')) {
            $validationResults->addError('from.isEmpty');
        } else {
            $from = strtotime($lending->getFrom());
            if ($from === false) {
                $validationResults->addError('from.invalid');
            }
        }

        $until = false;
        if ($lending->getUntil() == null || str_starts_with($lending->getUntil(), '1970-01-01')) {
            $validationResults->addError('until.isEmpty');
        } else {
            $until = strtotime($lending->getUntil());
            if ($until === false) {
                $validationResults->addError('until.invalid');
            }
        }

        if ($from !== false && $until !== false && $from > $until) {
            $validationResults->addError('until.isBeforeFrom');
        } else {
            // don't ask the hook for a period which is rejected anyway
            $isPeriodPlausible = $from !== false && $until !== false && $until >= time()
                && (!$fromMustBeInFuture || $from >= time());
            $reasonsForPreventionService = $flexformSettings['reasonsForPreventionService'];
            if ($isPeriodPlausible && !empty($reasonsForPreventionService) && class_exists($reasonsForPreventionService)) {
                $storageUids = GeneralUtility::intExplode(',', $flexformSettings['reasonsForPreventionServiceStorageUids'], TRUE);
                if (str_starts_with($reasonsForPreventionService, "\\")) {
                    $reasonsForPreventionService = substr($reasonsForPreventionService, 1);
                }
                $reasonsForPrevention = GeneralUtility::makeInstance($reasonsForPreventionService)::reasonsForPreventionAction
                (
                    $storageUids,
                    LendingRepository::string2DateTime($lending->getFrom()),
                    LendingRepository::string2DateTime($lending->getUntil())
                );
                /** @var  array */
                $data = $reasonsForPrevention['data'];
                if (count($data) > 0) {
                    $reasonsForPreventionServiceTitle = $flexformSettings['reasonsForPreventionServiceTitle'];
                    $list = '';
                    if (!empty($reasonsForPreventionServiceTitle)) {
                        $list .= '<strong>' . $reasonsForPreventionServiceTitle . '</strong>';
                    }
                    $list .= '<ul>';
                    foreach ($data as $reason) {
                        $list .= '<li>' . $reason['description'] . '</li>';
                    }
                    $list .= '</ul>';
                    $validationResults->addWarning('reasonsForPrevention', [$list]);
                }
            }

            // individual objects can also be borrowed several times at the same time
            if ($lending->getObject() === null) {
                // the error 'object.isEmpty' is already set
            } else if ($lending->getObject()->isOverbookable()) {
                if (!$lending->getHighPriority() && $this->lendingRepository->existsOverlapsAvailabilityRequests($lending)) {
                    $validationResults->addWarning('existsOverlapsAvailabilityRequests');
                }

                // if the item is present more than once, the maximum number of pieces may not be exceeded
            } else {

                $available = $this->lendingService->getAvailableQuantity($lending, $lending->getObject());
                if ($available == 0) {
                    $validationResults->addError('quantity.notAvailable');
                } else if ($lending->getQuantity() > $available) {
                    $key = $available == 1 ? 'piece' : 'pieces';
                    $validationResults->addError('quantity.tooLarge', [
                        $available,
                        LocalizationUtility::translate($key, ValidationService::EXTENSION_NAME)
                    ]);
                } else {
                    $max = $this->lendingService->getRequestedQuantity($lending);
                    if ($max > 0) {
                        $key = $max == 1 ? 'piece' : 'pieces';
                        $validationResults->addInfo('quantity.availabilityRequests', [
                            $max,
                            LocalizationUtility::translate($key, ValidationService::EXTENSION_NAME)
                        ]);
                    }

                }

            }
        }

        if ($lending->getQuantity() < 1 && !$validationResults->hasError('quantity.notAvailable')) {
            $validationResults->addError('quantity.tooSmall');
        }

        if (strlen(trim($lending->getPurpose())) === 0) {
            $validationResults->addError('purpose.isEmpty');
        }
        return $validationResults;
    }


    /**
     * @param \Cylancer\CyLending\Domain\Model\Lending $lending
     * @param string[] $confirmedWarnings
     * @param array $flexformSettings
     * @return ValidationResults
     */
    public function validateReserve(
        Lending $lending,
        array $confirmedWarnings,
        array $flexformSettings,
    ): ValidationResults {

        /** @var ValidationResults $validationResults */
        $validationResults = $this->validate(
            $lending,
            $confirmedWarnings,
            $flexformSettings,
            fromMustBeInFuture: true,
        );

        $validationResults->setConfirmedWarnings($confirmedWarnings);

        if (!$validationResults->hasError('from.isEmpty') && !$validationResults->hasError('from.invalid')) {
            $from = strtotime($lending->getFrom());
            if ($from < time()) {
                $validationResults->addError('from.isInThePast');
            }
        }

        if (!$validationResults->hasError('until.isEmpty') && !$validationResults->hasError('until.invalid')) {
            $until = strtotime($lending->getUntil());
            if ($until < time()) {
                $validationResults->addError('until.isInThePast');
            }
        }

        $this->removeWarningsIfQuantityIsMissing($validationResults);
        return $validationResults;
    }

    /**
     * There is nothing to confirm if there are not enough pieces anyway.
     */
    private function removeWarningsIfQuantityIsMissing(ValidationResults $validationResults): void
    {
        if ($validationResults->hasError('quantity.tooLarge') || $validationResults->hasError('quantity.notAvailable')) {
            $validationResults->removeWarnings();
        }
    }

    /**
     *
     * @param Lending $lending
     * @param string[] $confirmedWarnings
     * @param array  $flexformSettings
     * @return ValidationResults
     */
    public function validateApprove(
        Lending $lending,
        array $confirmedWarnings,
        $flexformSettings,

    ): ValidationResults {
        /** @var ValidationResults $validationResults */
        $validationResults = $this->validate(
            $lending,
            $confirmedWarnings,
            $flexformSettings
        );

        if ($lending->getUid() !== null && $this->lendingRepository->findByUid($lending->getUid()) == null) {
            $validationResults->addError('requestDeleted');
        } else {
            if (!$this->canApproveLendingObject($lending->getObject())) {
                $validationResults->addError('userNotApprover.approve');
            }
            $displaced = count($this->lendingService->getLendingsToDisplace($lending));
            if ($displaced > 0) {
                $validationResults->addWarning('displacesLendings', [$displaced]);
            }
            // debug($lending->getState());
            if ($lending->getState() != Lending::STATE_AVAILABILITY_REQUEST) {
                $validationResults->addError('requestAlreadyBeenProcessed');
            }
            if (!$validationResults->hasError('until.isEmpty') && !$validationResults->hasError('until.invalid')) {
                $until = strtotime($lending->getUntil());
                if ($until < time()) {
                    $validationResults->addError('until.isInThePast');
                }
            }
        }

        $this->removeWarningsIfQuantityIsMissing($validationResults);
        return $validationResults;
    }


    public function validateCancelAvailabilityRequest(Lending $availabilityRequest): ValidationResults
    {
        /** @var ValidationResults $validationResults */
        $validationResults = $availabilityRequest->getValidationResults();
        if ($availabilityRequest->getBorrower()->getUid() != $this->frontendUserService->getCurrentUserUid()) {
            $validationResults->addError('notYourLending');
        }
        return $validationResults;
    }

    public function validateCancel(Lending $myLending): ValidationResults
    {
        /** @var ValidationResults $validationResults */
        $validationResults = $myLending->getValidationResults();
        if ($myLending->getBorrower()->getUid() != $this->frontendUserService->getCurrentUserUid()) {
            $validationResults->addError('notYourLending');
        }
        return $validationResults;
    }

    public function validateReject(Lending $lending): ValidationResults
    {
        /** @var ValidationResults $validationResults */
        $validationResults = new ValidationResults();
        if ($this->lendingRepository->findByUid($lending->getUid()) == null) {
            $validationResults->addError('requestDeleted');
        } else {
            if (!$this->canApproveLendingObject($lending->getObject())) {
                $validationResults->addError('userNotApprover.reject');
            }
            if ($lending->getState() != Lending::STATE_AVAILABILITY_REQUEST) {
                $validationResults->addError('requestAlreadyBeenProcessed');
            }
        }
        return $validationResults;
    }

    private function canApproveLendingObject(?LendingObject $lendingObject): bool
    {
        if ($lendingObject == null) {
            return false;
        }

        if ($lendingObject->getApproverGroup() == null) {
            return true;
        }
        $approverGroupUid = $lendingObject->getApproverGroup()->getUid();
        foreach ($this->frontendUserService->getCurrentUser()->getUsergroup() as $frontendUserGroup) {
            if ($this->frontendUserService->containsGroup($frontendUserGroup, $approverGroupUid)) {
                return true;
            }
        }
        return false;
    }

}