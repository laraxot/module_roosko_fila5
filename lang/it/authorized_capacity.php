<?php

declare(strict_types=1);

return [
    'table' => ['heading' => 'Limiti autorizzati: dal più pieno'],
    'fields' => [
        'ewc_code' => ['label' => 'Codice EER'],
        'warehouse' => ['label' => 'Magazzino'],
        'stock_of_limit' => ['label' => 'Giacenza / limite'],
        'state' => ['label' => 'Uso e stato'],
    ],
    'values' => [
        'usage_state' => ':usage · :state',
        'stock_of_limit' => ':stock di :limit',
    ],
    'empty_state' => [
        'heading' => 'Nessun limite di stoccaggio autorizzato',
        'description' => 'I limiti si impostano nei codici autorizzati dell\'autorizzazione dell\'impianto e si collegano alle aree con le regole di stoccaggio.',
    ],
];
