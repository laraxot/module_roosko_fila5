<?php

declare(strict_types=1);

return [
    'modal_heading' => 'Proponi una modifica a :site',
    'modal_description' => 'Numero RENTRI e stato del cantiere hanno valore legale per l\'impianto: la modifica vale solo dopo la sua approvazione. Riceverai l\'esito nella campanella.',
    'submit' => 'Invia la proposta',
    'current' => 'Valore attuale: :value',
    'pending_tooltip' => 'C\'è già una proposta in attesa per questo cantiere: aspetta l\'esito o ritirala da «Modifiche proposte»',
    'invalid_rentri_number' => 'Non è un numero di iscrizione RENTRI valido: inizia con OP, seguito da lettere e cifre (eventuali parti separate da trattino)',
    'success' => 'Proposta inviata all\'impianto',
    'error' => 'Proposta non inviata',
    'fields' => [
        'rentri_site_number' => ['label' => 'Numero di iscrizione RENTRI dell\'unità locale', 'placeholder' => 'OP…'],
        'is_active' => ['label' => 'Cantiere attivo'],
        'request_note' => ['label' => 'Nota per l\'impianto', 'helper_text' => 'Facoltativa: perché cambia (es. nuova iscrizione, cantiere chiuso)'],
    ],
];
