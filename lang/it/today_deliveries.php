<?php

declare(strict_types=1);

return [
    'table' => ['heading' => 'Conferimenti di oggi'],
    'fields' => [
        'code' => ['label' => 'Codice'],
        'arrived_at' => ['label' => 'Ora'],
        'fir_number' => ['label' => 'FIR'],
        'status' => ['label' => 'Stato'],
        'accepted_kg' => ['label' => 'Accettati (kg)'],
    ],
    'empty_state' => [
        'heading' => 'Nessun conferimento oggi',
        'description' => 'I conferimenti compaiono qui quando l\'accettazione registra l\'arrivo di un carico con il suo FIR.',
    ],
];
