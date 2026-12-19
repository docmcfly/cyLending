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
            'title' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject',
            'label' => 'title',
            'tstamp' => 'tstamp',
            'crdate' => 'crdate',
            'delete' => 'deleted',
            'default_sortby' => 'title',
            'iconfile' => 'EXT:cy_lending/Resources/Public/Icons/LendingObject.svg',
        ],
        'types' => [
            '1' => [
                'showitem' => 'group_name, title, approver_group, observer_group, high_priority_group, quantity, allow_overbooking, color'
            ]
        ],
        'columns' => [
            'group_name' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.group_name',
                'config' => [
                    'type' => 'input',
                    'nullable' => false,
                    'eval' => 'trim',
                    'max' => 255,
                    'min' => 0,
                    'required' => false,
                ]
            ],
            'title' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.title',
                'config' => [
                    'type' => 'input',
                    'nullable' => false,
                    'eval' => 'trim',
                    'max' => 255,
                    'min' => 3,
                    'required' => true,
                ]
            ],
            'color' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.color',
                'config' => [
                    'type' => 'color',
                    'required' => true,
                    'searchable' => false,
                    'default' => '#b5b5b5',
                ]
            ],
            'approver_group' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.approver_group',
                'description' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.approver_group.description',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'foreign_table' => 'fe_groups',
                    'maxitems' => 1,
                    'minitems' => 0,
                    'items' => [
                        [
                            'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.approver_group.none',
                            'value' =>  0
                        ]
                    ],
                ]
            ],
            'observer_group' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.observer_group',
                'description' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.observer_group.description',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'foreign_table' => 'fe_groups',
                    'maxitems' => 1,
                    'minitems' => 0,
                    'items' => [
                        [
                            'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.observer_group.none',
                            'value' =>  0
                        ]
                    ],
                ]
            ],
            'high_priority_group' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.high_priority_group',
                'description' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.high_priority_group.description',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'foreign_table' => 'fe_groups',
                    'maxitems' => 1,
                    'minitems' => 0,
                    'items' => [
                        [
                            'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.high_priority_group.none',
                            'value' =>  0
                        ]
                    ],
                ]
            ],
            'quantity' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.quantity',
                'description' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.quantity.description',
                'config' => [
                    'type' => 'number',
                    'required' => true,
                    'default' => 1,
                    'range' => [
                        'lower' => 1,
                        'upper' => 1000
                    ],
                ],
                'onChange' => 'reload',
            ],
            // existing records get 1 (database default, the former behavior), new records start with 0
            'allow_overbooking' => [
                'label' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.allow_overbooking',
                'description' => 'LLL:EXT:cy_lending/Resources/Private/Language/locallang_db.xlf:tx_cylending_domain_model_lendingobject.allow_overbooking.description',
                'displayCond' => 'FIELD:quantity:=:1',
                'config' => [
                    'type' => 'check',
                    'renderType' => 'checkboxToggle',
                    'default' => 0,
                ],
            ],
        ]

    ];