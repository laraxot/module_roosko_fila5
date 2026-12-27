<?php

declare(strict_types=1);

return [
    'navigation' => [
        'label' => 'Modifiche proposte',
        'group' => 'I miei rifiuti',
        'icon' => 'heroicon-o-clipboard-document-check',
        'sort' => 15,
    ],
    'label' => 'Proposta di modifica',
    'plural_label' => 'Modifiche proposte',
    'plural' => ['label' => 'Modifiche proposte'],
    'actions' => [
        'cancel' => ['label' => 'Ritira', 'icon' => 'heroicon-o-arrow-uturn-left', 'tooltip' => 'Ritira la proposta finché è in attesa'],
    ],
];
