<?php

declare(strict_types=1);

return [
    'modal_heading' => 'Propose a change to :site',
    'modal_description' => 'The site\'s RENTRI number and status have legal value for the plant: the change only takes effect once the plant approves it. You will get the outcome in the bell.',
    'submit' => 'Send the request',
    'current' => 'Current value: :value',
    'pending_tooltip' => 'A request for this site is already pending: wait for the outcome or withdraw it from «Change requests»',
    'invalid_rentri_number' => 'Not a valid RENTRI registration number: it starts with OP, followed by letters and digits (parts may be separated by a hyphen)',
    'success' => 'Request sent to the plant',
    'error' => 'Request not sent',
    'fields' => [
        'rentri_site_number' => ['label' => 'Local unit RENTRI registration number', 'placeholder' => 'OP…'],
        'is_active' => ['label' => 'Site active'],
        'request_note' => ['label' => 'Note for the plant', 'helper_text' => 'Optional: why it changes (e.g. new registration, site closed)'],
    ],
];
