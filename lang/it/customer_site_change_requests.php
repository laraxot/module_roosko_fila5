<?php

declare(strict_types=1);

return [
    'fields' => [
        'created_at' => ['label' => 'Proposta il'],
        'site' => ['name' => ['label' => 'Cantiere']],
        'changes' => ['label' => 'Modifica proposta'],
        'status' => ['label' => 'Stato'],
        'decision_reason' => ['label' => 'Motivo dell\'impianto'],
    ],
    'filters' => [
        'status' => ['label' => 'Stato'],
    ],
    'actions' => [
        'cancel' => ['label' => 'Ritira', 'icon' => 'heroicon-o-arrow-uturn-left', 'tooltip' => 'Ritira la proposta finché è in attesa'],
    ],
    'table' => [
        'empty_state' => [
            'heading' => 'Nessuna proposta di modifica',
            'description' => 'Per cambiare il numero RENTRI o lo stato di un cantiere, apri il cantiere e usa «Proponi modifica»: l\'impianto la approva o la respinge.',
        ],
    ],
];
