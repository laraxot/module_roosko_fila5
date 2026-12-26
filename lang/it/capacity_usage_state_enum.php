<?php

declare(strict_types=1);

return [
    'label' => 'Stato del limite autorizzato',
    'values' => [
        'regular' => ['label' => 'Regolare', 'color' => 'gray', 'icon' => 'heroicon-o-check-circle', 'description' => 'Sotto la soglia di attenzione'],
        'warning' => ['label' => 'Attenzione', 'color' => 'warning', 'icon' => 'heroicon-o-exclamation-triangle', 'description' => 'Oltre la soglia di attenzione: programmare uscite o lavorazioni'],
        'critical' => ['label' => 'Quasi pieno', 'color' => 'danger', 'icon' => 'heroicon-o-exclamation-circle', 'description' => 'Vicino al limite: a breve lo stoccaggio di questo codice verrà rifiutato'],
        'full' => ['label' => 'Pieno', 'color' => 'danger', 'icon' => 'heroicon-o-no-symbol', 'description' => 'Limite raggiunto: nuove unità di questo codice vengono rifiutate'],
    ],
];
