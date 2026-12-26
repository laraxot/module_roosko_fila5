<?php

declare(strict_types=1);

return [
    'label' => 'Authorized limit state',
    'values' => [
        'regular' => ['label' => 'Regular', 'color' => 'gray', 'icon' => 'heroicon-o-check-circle', 'description' => 'Below the warning threshold'],
        'warning' => ['label' => 'Warning', 'color' => 'warning', 'icon' => 'heroicon-o-exclamation-triangle', 'description' => 'Above the warning threshold: plan shipments or processing'],
        'critical' => ['label' => 'Almost full', 'color' => 'danger', 'icon' => 'heroicon-o-exclamation-circle', 'description' => 'Close to the limit: storing this code will soon be refused'],
        'full' => ['label' => 'Full', 'color' => 'danger', 'icon' => 'heroicon-o-no-symbol', 'description' => 'Limit reached: new units of this code are refused'],
    ],
];
