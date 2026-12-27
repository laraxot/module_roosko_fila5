<?php

declare(strict_types=1);

return [
    'navigation' => [
        'name' => 'Modifiche dei cantieri',
        'plural' => 'Modifiche dei cantieri',
        'group' => ['name' => 'Clienti'],
        'label' => 'Modifiche dei cantieri',
        'icon' => 'heroicon-o-clipboard-document-check',
        'sort' => 50,
    ],
    'label' => 'Proposta di modifica',
    'plural_label' => 'Proposte di modifica',
    'fields' => [
        'created_at' => ['label' => 'Proposta il'],
        'status' => ['label' => 'Stato'],
    ],
    'actions' => [
        'view' => ['label' => 'Apri', 'icon' => 'heroicon-o-eye', 'tooltip' => 'Apri la proposta'],
        'approve' => ['label' => 'Approva', 'icon' => 'heroicon-o-check-circle', 'tooltip' => 'Applica la modifica al cantiere'],
        'reject' => ['label' => 'Respingi', 'icon' => 'heroicon-o-x-circle', 'tooltip' => 'Respingi la proposta con un motivo'],
        'back' => ['label' => 'Indietro', 'icon' => 'heroicon-o-arrow-left', 'tooltip' => 'Torna all\'elenco'],
    ],
];
