<?php

declare(strict_types=1);

return [
    'table' => ['heading' => 'On site by EWC code'],
    'fields' => [
        'warehouse' => ['label' => 'Warehouse'],
        'ewc_code' => ['label' => 'EWC code'],
        'units_count' => ['label' => 'Units'],
        'stock_kg' => ['label' => 'Stock (kg)'],
    ],
    'empty_state' => [
        'heading' => 'No units in stock',
        'description' => 'Units show up here once an accepted delivery is stored in a location.',
    ],
];
