<?php

declare(strict_types=1);

return [
    'table' => [
        'empty_state' => ['heading' => 'No deliveries', 'description' => 'Deliveries from your sites appear here once the plant records them.'],
        'heading' => 'Latest deliveries',
    ],
    'fields' => [
        'code' => ['label' => 'Code'],
        'arrived_at' => ['label' => 'Arrival'],
        'fir_number' => ['label' => 'Waste form'],
        'fir' => [
            'producerSite' => ['name' => ['label' => 'Site']],
        ],
        'accepted_kg' => ['label' => 'Accepted (kg)'],
        'status' => ['label' => 'Status'],
    ],
];
