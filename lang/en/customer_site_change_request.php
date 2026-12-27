<?php

declare(strict_types=1);

return [
    'navigation' => [
        'label' => 'Change requests',
        'group' => 'My waste',
        'icon' => 'heroicon-o-clipboard-document-check',
        'sort' => 15,
    ],
    'label' => 'Change request',
    'plural_label' => 'Change requests',
    'plural' => ['label' => 'Change requests'],
    'actions' => [
        'cancel' => ['label' => 'Withdraw', 'icon' => 'heroicon-o-arrow-uturn-left', 'tooltip' => 'Withdraw the request while it is pending'],
    ],
];
