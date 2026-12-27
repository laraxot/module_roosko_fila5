<?php

declare(strict_types=1);

return [
    'sections' => [
        'site' => ['label' => 'Cantiere', 'heading' => 'Cantiere'],
        'deliveries' => ['label' => 'Conferimenti', 'heading' => 'Conferimenti'],
        'change_requests' => ['label' => 'Modifiche proposte', 'heading' => 'Modifiche proposte', 'description' => 'Numero RENTRI e stato cambiano solo quando l\'impianto approva la proposta'],
    ],
    'change_requests' => [
        'empty' => 'Nessuna proposta: per cambiare numero RENTRI o stato usa «Proponi modifica» in alto.',
        'columns' => [
            'requested_at' => 'Proposta il',
            'changes' => 'Modifica',
            'status' => 'Esito',
            'decision_reason' => 'Motivo dell\'impianto',
        ],
    ],
    'fields' => [
        'name' => ['label' => 'Nome'],
        'operator' => ['business_name' => ['label' => 'Impresa']],
        'rentri_site_number' => ['label' => 'N. iscrizione RENTRI'],
        'is_active' => ['label' => 'Attivo'],
        'address' => ['full_address' => ['label' => 'Indirizzo']],
        'delivered_kg' => ['label' => 'Totale accettato'],
    ],
];
