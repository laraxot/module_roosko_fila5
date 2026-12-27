<?php

declare(strict_types=1);

return [
    'modal_heading' => 'Reject the change to :site?',
    'modal_description' => ':changes. The site stays as it is; the customer reads the reason.',
    'submit' => 'Reject the request',
    'success' => 'Change to :site rejected',
    'error' => 'Request not rejected',
    'fields' => [
        'reason' => ['label' => 'Reason', 'helper_text' => 'What the customer needs to know or fix', 'placeholder' => 'E.g. the number does not match the local unit\'s RENTRI registration'],
    ],
];
