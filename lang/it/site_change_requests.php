<?php

declare(strict_types=1);

return [
    'fields' => [
        'created_at' => ['label' => 'Proposta il'],
        'site' => [
            'name' => ['label' => 'Cantiere'],
            'operator' => ['business_name' => ['label' => 'Cliente']],
        ],
        'changes' => ['label' => 'Modifica proposta'],
        'status' => ['label' => 'Stato'],
        'requester_name' => ['label' => 'Proposta da'],
        'decided_at' => ['label' => 'Decisa il'],
    ],
    'filters' => [
        'status' => ['label' => 'Stato'],
    ],
    'actions' => [
        'view' => ['label' => 'Apri', 'icon' => 'heroicon-o-eye', 'tooltip' => 'Apri la proposta'],
        'approve' => ['label' => 'Approva', 'icon' => 'heroicon-o-check-circle', 'tooltip' => 'Applica la modifica al cantiere'],
        'reject' => ['label' => 'Respingi', 'icon' => 'heroicon-o-x-circle', 'tooltip' => 'Respingi la proposta con un motivo'],
    ],
    'table' => [
        'empty_state' => [
            'heading' => 'Nessuna proposta dai clienti',
            'description' => 'Quando un cliente propone di cambiare il numero RENTRI o lo stato di un suo cantiere, la proposta arriva qui e nella campanella.',
        ],
    ],
];
