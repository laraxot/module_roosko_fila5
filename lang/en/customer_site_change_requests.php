<?php

declare(strict_types=1);

return [
    'fields' => [
        'created_at' => ['label' => 'Requested on'],
        'site' => ['name' => ['label' => 'Site']],
        'changes' => ['label' => 'Proposed change'],
        'status' => ['label' => 'Status'],
        'decision_reason' => ['label' => 'Plant\'s reason'],
    ],
    'filters' => [
        'status' => ['label' => 'Status'],
    ],
    'actions' => [
        'cancel' => ['label' => 'Withdraw', 'icon' => 'heroicon-o-arrow-uturn-left', 'tooltip' => 'Withdraw the request while it is pending'],
    ],
    'table' => [
        'empty_state' => [
            'heading' => 'No change requests',
            'description' => 'To change a site\'s RENTRI number or status, open the site and use «Propose change»: the plant approves or rejects it.',
        ],
    ],
];
