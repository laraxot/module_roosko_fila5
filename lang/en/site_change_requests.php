<?php

declare(strict_types=1);

return [
    'fields' => [
        'created_at' => ['label' => 'Requested on'],
        'site' => [
            'name' => ['label' => 'Site'],
            'operator' => ['business_name' => ['label' => 'Customer']],
        ],
        'changes' => ['label' => 'Proposed change'],
        'status' => ['label' => 'Status'],
        'requester_name' => ['label' => 'Requested by'],
        'decided_at' => ['label' => 'Decided on'],
    ],
    'filters' => [
        'status' => ['label' => 'Status'],
    ],
    'actions' => [
        'view' => ['label' => 'Open', 'icon' => 'heroicon-o-eye', 'tooltip' => 'Open the request'],
        'approve' => ['label' => 'Approve', 'icon' => 'heroicon-o-check-circle', 'tooltip' => 'Apply the change to the site'],
        'reject' => ['label' => 'Reject', 'icon' => 'heroicon-o-x-circle', 'tooltip' => 'Reject the request with a reason'],
    ],
    'table' => [
        'empty_state' => [
            'heading' => 'No requests from customers',
            'description' => 'When a customer proposes to change the RENTRI number or the status of one of their sites, the request shows up here and in the bell.',
        ],
    ],
];
