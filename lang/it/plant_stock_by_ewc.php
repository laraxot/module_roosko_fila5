<?php

declare(strict_types=1);

return [
    'table' => ['heading' => 'In piazzale per codice EER'],
    'fields' => [
        'warehouse' => ['label' => 'Magazzino'],
        'ewc_code' => ['label' => 'Codice EER'],
        'units_count' => ['label' => 'Unità'],
        'stock_kg' => ['label' => 'Giacenza (kg)'],
    ],
    'empty_state' => [
        'heading' => 'Nessuna unità in giacenza',
        'description' => 'Le unità compaiono qui quando un conferimento accettato viene stoccato in una posizione.',
    ],
];
