<?php

declare(strict_types=1);

return [
    'sections' => [
        'site' => ['label' => 'Site', 'heading' => 'Site'],
        'deliveries' => ['label' => 'Deliveries', 'heading' => 'Deliveries'],
        'change_requests' => ['label' => 'Change requests', 'heading' => 'Change requests', 'description' => 'RENTRI number and status only change once the plant approves the request'],
    ],
    'change_requests' => [
        'empty' => 'No requests: to change the RENTRI number or status use «Propose change» above.',
        'columns' => [
            'requested_at' => 'Requested on',
            'changes' => 'Change',
            'status' => 'Outcome',
            'decision_reason' => 'Plant\'s reason',
        ],
    ],
    'fields' => [
        'name' => ['label' => 'Name'],
        'operator' => ['business_name' => ['label' => 'Company']],
        'rentri_site_number' => ['label' => 'RENTRI registration no.'],
        'is_active' => ['label' => 'Active'],
        'address' => ['full_address' => ['label' => 'Address']],
        'delivered_kg' => ['label' => 'Total accepted'],
    ],
];
