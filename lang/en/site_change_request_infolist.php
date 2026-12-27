<?php

declare(strict_types=1);

return [
    'sections' => [
        'request' => ['label' => 'Request', 'heading' => 'Request'],
        'changes' => ['label' => 'What changes', 'heading' => 'What changes', 'description' => 'Value when requested, proposed value and current value on the site'],
        'history' => ['label' => 'Site history', 'heading' => 'Site history'],
    ],
    'fields' => [
        'site' => [
            'name' => ['label' => 'Site'],
            'operator' => ['business_name' => ['label' => 'Customer']],
        ],
        'status' => ['label' => 'Status'],
        'created_at' => ['label' => 'Requested on'],
        'requester_name' => ['label' => 'Requested by'],
        'request_note' => ['label' => 'Customer note'],
        'decided_at' => ['label' => 'Decided on'],
        'decider_name' => ['label' => 'Decided by'],
        'decision_reason' => ['label' => 'Rejection reason'],
    ],
    'columns' => [
        'field' => 'Data',
        'previous' => 'When requested',
        'requested' => 'Proposed',
        'current' => 'Current',
        'requested_at' => 'Requested on',
        'changes' => 'Change',
        'status' => 'Status',
        'decision' => 'Reason',
    ],
    'outdated' => 'changed after the request: cannot be approved',
];
