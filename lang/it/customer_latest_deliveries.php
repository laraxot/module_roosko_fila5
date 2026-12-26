<?php

declare(strict_types=1);

return [
    'table' => [
        'empty_state' => ['heading' => 'Nessun conferimento', 'description' => 'I conferimenti dei tuoi cantieri compaiono qui quando l\'impianto li registra.'],
        'heading' => 'Ultimi conferimenti',
    ],
    'fields' => [
        'code' => ['label' => 'Codice'],
        'arrived_at' => ['label' => 'Arrivo'],
        'fir_number' => ['label' => 'FIR'],
        'fir' => [
            'producerSite' => ['name' => ['label' => 'Cantiere']],
        ],
        'accepted_kg' => ['label' => 'Accettati (kg)'],
        'status' => ['label' => 'Stato'],
    ],
];
