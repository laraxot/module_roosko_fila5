<?php

declare(strict_types=1);

// Nome del lavoro e una riga di descrizione: schede dell'hub `/admin` e menu del pannello principale
// (convenzione Xot `<modulo>::module.name` / `.description`, GetModuleLabelAction).
return [
    'name' => 'Impianto',
    'description' => 'Conferimenti, accettazione, lotti, uscite e pagina operatore.',
    // Nome dell'area sul login di ogni pannello del modulo (XotBaseLogin): lo stesso della pagina d'ingresso pubblica.
    'panels' => [
        'admin' => 'Personale dell\'impianto',
        'customer' => 'Area clienti',
    ],
];
