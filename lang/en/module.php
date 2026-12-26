<?php

declare(strict_types=1);

// Nome del lavoro e una riga di descrizione: schede dell'hub `/admin` e menu del pannello principale
// (convenzione Xot `<modulo>::module.name` / `.description`, GetModuleLabelAction).
return [
    'name' => 'Plant',
    'description' => 'Deliveries, acceptance, lots, shipments and the operator page.',
    // Nome dell'area sul login di ogni pannello del modulo (XotBaseLogin): lo stesso della pagina d'ingresso pubblica.
    'panels' => [
        'admin' => 'Plant staff',
        'customer' => 'Customer area',
    ],
];
