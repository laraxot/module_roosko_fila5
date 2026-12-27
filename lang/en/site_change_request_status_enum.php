<?php

declare(strict_types=1);

return [
    'label' => 'Request status',
    'values' => [
        'pending' => ['label' => 'Pending', 'color' => 'warning', 'icon' => 'heroicon-o-clock', 'description' => 'Waiting for the plant to decide'],
        'approved' => ['label' => 'Approved', 'color' => 'success', 'icon' => 'heroicon-o-check-circle', 'description' => 'Change applied to the site'],
        'rejected' => ['label' => 'Rejected', 'color' => 'danger', 'icon' => 'heroicon-o-x-circle', 'description' => 'Change not applied, with a reason'],
        'cancelled' => ['label' => 'Withdrawn', 'color' => 'gray', 'icon' => 'heroicon-o-arrow-uturn-left', 'description' => 'Withdrawn by the customer before the decision'],
    ],
];
