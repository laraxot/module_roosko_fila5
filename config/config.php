<?php

declare(strict_types=1);

return [
    'navigation_sort' => 1,
    'name' => 'Roosko',
    'description' => 'Gestione impianto di trattamento e cernita rifiuti',
    'icon' => 'heroicon-o-truck',
    'navigation' => [
        'enabled' => true,
        'sort' => 10,
    ],

    /*
     * Code su cui accodare il lavoro asincrono (null = coda di default del connettore).
     */
    /*
     * Ingresso pubblico (routes/web.php): scelta fra pannello dell'impianto e area clienti al posto delle
     * pagine del tema pubblico.
     */
    'public_entry' => [
        'enabled' => true,
    ],

    'queues' => [
        'labels' => null,
        'rentri' => null,
    ],

    /*
     * Soglie (% del limite istantaneo autorizzato) dello stato dei codici EER in dashboard
     * (GetAuthorizedCapacityAction, CapacityUsageStateEnum): da `warning` «Attenzione», da `danger`
     * «Quasi pieno». Il pieno (100%) non e' configurabile: li' il guard di stoccaggio rifiuta le unita'.
     */
    'authorization_usage_thresholds' => [
        'warning' => 80.0,
        'danger' => 95.0,
    ],
];
