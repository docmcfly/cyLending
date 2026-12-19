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

use Cylancer\CyLending\Controller\AjaxConnectController;
use Cylancer\CyLending\Controller\LendingController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') || die('Access denied.');


ExtensionUtility::configurePlugin(
    'CyLending',
    'Lending',
    [
        LendingController::class => [
            'show',
            'reserve',
        ],
        AjaxConnectController::class => [
            'getEvents',
            'getMaxQuantity',
            'getReserveForm',
            'reserve',
            'getMyLendings',
            'cancelMyLending',
            'getMyAvailabilityRequests',
            'cancelMyAvailabilityRequest',
            'isAvailabilityRequestsVisible',
            'getAvailabilityRequests',
            'approve',
            'reject',
        ]
    ],
    // non-cacheable actions
    [
        LendingController::class => [
            'show',
            'reserve',
        ],
        AjaxConnectController::class => [
            'getEvents',
            'getMaxQuantity',
            'getReserveForm',
            'reserve',
            'getMyLendings',
            'cancelMyLending',
            'getMyAvailabilityRequests',
            'cancelMyAvailabilityRequest',
            'isAvailabilityRequestsVisible',
            'getAvailabilityRequests',
            'approve',
            'reject',
        ]
    ],
    ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT
);



// E-Mail-Templates
// Numeric keys: the TemplatedEmailFactory fails with string keys if a site sets own e-mail paths
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['templateRootPaths'][1796327221] = 'EXT:cy_lending/Resources/Private/Templates/ApproverMessageMail/';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['templateRootPaths'][1796327222] = 'EXT:cy_lending/Resources/Private/Templates/AvailabilityRequestResultMail/';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['templateRootPaths'][1796327223] = 'EXT:cy_lending/Resources/Private/Templates/InformCancelLendingMail/';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['templateRootPaths'][1796327224] = 'EXT:cy_lending/Resources/Private/Templates/InformCancelAvailabilityRequestMail/';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['templateRootPaths'][1796327225] = 'EXT:cy_lending/Resources/Private/Templates/InformPreviousBorrowerMail/';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['templateRootPaths'][1796327226] = 'EXT:cy_lending/Resources/Private/Templates/ObserverMessageMail/';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['layoutRootPaths'][1796327221] = 'EXT:cy_lending/Resources/Private/Layouts/';
