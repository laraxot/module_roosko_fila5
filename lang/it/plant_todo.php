<?php

declare(strict_types=1);

return [
    'heading' => 'Da fare',
    'items' => [
        'open_deliveries' => [
            'label' => 'Conferimenti da chiudere',
            'pending' => 'Da pesare, verificare o accettare',
            'none' => 'Nessun carico in attesa',
        ],
        'quarantined_units' => [
            'label' => 'Unità in quarantena',
            'pending' => 'In attesa di esito: liberare o respingere',
            'none' => 'Nessuna unità in quarantena',
        ],
        'draft_firs' => [
            'label' => 'FIR in bozza',
            'pending' => 'Da completare ed emettere',
            'none' => 'Nessuna bozza aperta',
        ],
        'failed_rentri_transmissions' => [
            'label' => 'Trasmissioni RENTRI fallite',
            'pending' => 'Da correggere e ritentare',
            'none' => 'Nessun errore di trasmissione',
        ],
        'running_processing_orders' => [
            'label' => 'Lavorazioni in corso',
            'pending' => 'Da chiudere a fine trattamento',
            'none' => 'Nessuna lavorazione aperta',
        ],
        'pending_site_change_requests' => [
            'label' => 'Modifiche dei cantieri',
            'pending' => 'Proposte dei clienti da approvare o respingere',
            'none' => 'Nessuna proposta in attesa',
        ],
        'capacity_codes' => [
            'label' => 'Codici EER oltre soglia',
            'pending' => 'Programmare uscite o lavorazioni',
            'critical' => 'Quasi pieni o pieni: :count',
            'none' => 'Tutti sotto la soglia di attenzione',
        ],
    ],
];
