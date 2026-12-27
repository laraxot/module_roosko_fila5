<?php

declare(strict_types=1);

return [
    'heading' => 'To do',
    'items' => [
        'open_deliveries' => [
            'label' => 'Deliveries to close',
            'pending' => 'To weigh, inspect or accept',
            'none' => 'No loads waiting',
        ],
        'quarantined_units' => [
            'label' => 'Units in quarantine',
            'pending' => 'Awaiting outcome: release or reject',
            'none' => 'No units in quarantine',
        ],
        'draft_firs' => [
            'label' => 'Draft FIRs',
            'pending' => 'To complete and issue',
            'none' => 'No open drafts',
        ],
        'failed_rentri_transmissions' => [
            'label' => 'Failed RENTRI transmissions',
            'pending' => 'To fix and retry',
            'none' => 'No transmission errors',
        ],
        'running_processing_orders' => [
            'label' => 'Processing in progress',
            'pending' => 'To close when treatment ends',
            'none' => 'No open processing',
        ],
        'pending_site_change_requests' => [
            'label' => 'Site changes',
            'pending' => 'Customer requests to approve or reject',
            'none' => 'No pending requests',
        ],
        'capacity_codes' => [
            'label' => 'EWC codes above threshold',
            'pending' => 'Plan shipments or processing',
            'critical' => 'Almost full or full: :count',
            'none' => 'All below the warning threshold',
        ],
    ],
];
