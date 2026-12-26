<?php

declare(strict_types=1);

return [
    'table' => ['heading' => 'Authorized limits: fullest first'],
    'fields' => [
        'ewc_code' => ['label' => 'EWC code'],
        'warehouse' => ['label' => 'Warehouse'],
        'stock_of_limit' => ['label' => 'Stock / limit'],
        'state' => ['label' => 'Usage and state'],
    ],
    'values' => [
        'usage_state' => ':usage · :state',
        'stock_of_limit' => ':stock of :limit',
    ],
    'empty_state' => [
        'heading' => 'No authorized storage limits',
        'description' => 'Limits are set on the authorized codes of the plant authorization and linked to areas through storage rules.',
    ],
];
