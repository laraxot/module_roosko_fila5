<?php

declare(strict_types=1);

return [
    'sections' => [
        'request' => ['label' => 'Proposta', 'heading' => 'Proposta'],
        'changes' => ['label' => 'Cosa cambia', 'heading' => 'Cosa cambia', 'description' => 'Valore al momento della proposta, valore proposto e valore attuale del cantiere'],
        'history' => ['label' => 'Storico del cantiere', 'heading' => 'Storico del cantiere'],
    ],
    'fields' => [
        'site' => [
            'name' => ['label' => 'Cantiere'],
            'operator' => ['business_name' => ['label' => 'Cliente']],
        ],
        'status' => ['label' => 'Stato'],
        'created_at' => ['label' => 'Proposta il'],
        'requester_name' => ['label' => 'Proposta da'],
        'request_note' => ['label' => 'Nota del cliente'],
        'decided_at' => ['label' => 'Decisa il'],
        'decider_name' => ['label' => 'Decisa da'],
        'decision_reason' => ['label' => 'Motivo del respingimento'],
    ],
    'columns' => [
        'field' => 'Dato',
        'previous' => 'Alla proposta',
        'requested' => 'Proposto',
        'current' => 'Attuale',
        'requested_at' => 'Proposta il',
        'changes' => 'Modifica',
        'status' => 'Stato',
        'decision' => 'Motivo',
    ],
    'outdated' => 'cambiato dopo la proposta: non approvabile',
];
