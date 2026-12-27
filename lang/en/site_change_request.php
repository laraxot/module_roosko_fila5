<?php

declare(strict_types=1);

return [
    'navigation' => [
        'name' => 'Site changes',
        'plural' => 'Site changes',
        'group' => ['name' => 'Customers'],
        'label' => 'Site changes',
        'icon' => 'heroicon-o-clipboard-document-check',
        'sort' => 50,
    ],
    'label' => 'Change request',
    'plural_label' => 'Change requests',
    'fields' => [
        'created_at' => ['label' => 'Requested on'],
        'status' => ['label' => 'Status'],
    ],
    'actions' => [
        'view' => ['label' => 'Open', 'icon' => 'heroicon-o-eye', 'tooltip' => 'Open the request'],
        'approve' => ['label' => 'Approve', 'icon' => 'heroicon-o-check-circle', 'tooltip' => 'Apply the change to the site'],
        'reject' => ['label' => 'Reject', 'icon' => 'heroicon-o-x-circle', 'tooltip' => 'Reject the request with a reason'],
        'back' => ['label' => 'Back', 'icon' => 'heroicon-o-arrow-left', 'tooltip' => 'Back to the list'],
    ],
];
