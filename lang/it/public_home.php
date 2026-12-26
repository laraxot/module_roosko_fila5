<?php

declare(strict_types=1);

return [
    'title' => 'Roosko — accesso',
    'heading' => 'Gestione rifiuti dell\'impianto',
    'intro' => 'Scegli l\'area in cui entrare con le credenziali che ti ha dato l\'impianto.',
    'plant' => [
        // il titolo della scelta e' il nome dell'area: roosko::module.panels.{admin,customer}, lo stesso del login
        'description' => 'Piazzale, accettazione, lavorazioni, uscite, registri e RENTRI.',
    ],
    'customer' => [
        // il titolo della scelta e' il nome dell'area: roosko::module.panels.{admin,customer}, lo stesso del login
        'description' => 'I tuoi cantieri, i conferimenti e i formulari.',
    ],
    'footer' => 'Accesso riservato. Per un nuovo account rivolgiti all\'ufficio accettazione dell\'impianto.',
];
