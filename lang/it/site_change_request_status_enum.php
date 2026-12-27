<?php

declare(strict_types=1);

return [
    'label' => 'Stato della proposta',
    'values' => [
        'pending' => ['label' => 'In attesa', 'color' => 'warning', 'icon' => 'heroicon-o-clock', 'description' => 'L\'impianto deve ancora decidere'],
        'approved' => ['label' => 'Approvata', 'color' => 'success', 'icon' => 'heroicon-o-check-circle', 'description' => 'Modifica applicata al cantiere'],
        'rejected' => ['label' => 'Respinta', 'color' => 'danger', 'icon' => 'heroicon-o-x-circle', 'description' => 'Modifica non applicata, con motivo'],
        'cancelled' => ['label' => 'Ritirata', 'color' => 'gray', 'icon' => 'heroicon-o-arrow-uturn-left', 'description' => 'Ritirata dal cliente prima della decisione'],
    ],
];
