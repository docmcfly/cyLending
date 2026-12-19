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

return
    [
        'ctrl' => [
            'title' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending',
            'label' => 'object',
            'tstamp' => 'tstamp',
            'crdate' => 'crdate',
            'delete' => 'deleted',
            'default_sortby' => 'from DESC, purpose ASC',
            'iconfile' => 'EXT:cy_lending/Resources/Public/Icons/Lending.svg',
        ],
        'types' => [
            '1' => [
                'showitem' => 'object, quantity, from, until, borrower, purpose, high_priority, state, approver'
            ]
        ],
        'columns' => [

            'object' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending.object',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'foreign_table' => 'tx_cylending_domain_model_lendingobject',
                    'minitems' => 1,
                    'maxitems' => 1,
                    'required' => true,
                ]
            ],
            'from' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending.from',
                'config' => [
                    'type' => 'datetime',
                    'dbType' => 'datetime',
                    'format' => 'datetime',
                    'required' => true,
                ]
            ],
            'until' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending.until',
                'config' => [
                    'type' => 'datetime',
                    'dbType' => 'datetime',
                    'format' => 'datetime',
                    'required' => true,
                ]
            ],
            'borrower' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending.borrower',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'foreign_table' => 'fe_users',
                    'minitems' => 1,
                    'maxitems' => 1,
                    'required' => true,
                ]
            ],
            'purpose' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending.purpose',
                'config' => [
                    'type' => 'input',
                    'required' => true,
                ]
            ],
            'high_priority' => [
                'exclude' => false,
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending.high_priority',
                'config' => [
                    'type' => 'check',
                    'renderType' => 'checkboxToggle',
                    'items' => [
                        [
                            'label' => '',
                        ]
                    ],
                ]
            ],
            'state' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending.state',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'items' => [
                        [
                            'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending.state.unknown',
                            'value' => 0
                        ],
                        [
                            'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending.state.availabilityRequest',
                            'value' => 1
                        ],
                        [
                            'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending.state.approved',
                            'value' => 2
                        ],
                        [
                            'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending.state.rejected',
                            'value' => 3
                        ],
                        [
                            'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending.state.canceled',
                            'value' => 4
                        ],
                    ],
                    'minitems' => 1,
                    'maxitems' => 1,
                    'required' => true,
                ]
            ],
            'approver' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending.approver',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'foreign_table' => 'fe_users',
                    'minitems' => 1,
                    'maxitems' => 1,
                    'required' => true,
                ]
            ],
            'quantity' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lending.quantity',
                'config' => [
                    'type' => 'number',
                    'required' => true,
                    'default' => 1,
                    'range' => [
                        'lower' => 1,
                        'upper' => 1000
                    ],
                ],
            ],
        ]

    ];

