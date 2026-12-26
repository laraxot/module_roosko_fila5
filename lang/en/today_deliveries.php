<?php

declare(strict_types=1);

return [
    'table' => ['heading' => 'Today\'s deliveries'],
    'fields' => [
        'code' => ['label' => 'Code'],
        'arrived_at' => ['label' => 'Time'],
        'fir_number' => ['label' => 'FIR'],
        'status' => ['label' => 'Status'],
        'accepted_kg' => ['label' => 'Accepted (kg)'],
    ],
    'empty_state' => [
        'heading' => 'No deliveries today',
        'description' => 'Deliveries show up here when acceptance records the arrival of a load with its FIR.',
    ],
];
