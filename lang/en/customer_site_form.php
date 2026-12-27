<?php

declare(strict_types=1);

return [
    'fields' => [
        'operator_id' => ['label' => 'Company', 'helper_text' => 'Company of your group the site belongs to'],
        'name' => ['label' => 'Site name'],
        'rentri_site_number' => [
            'label' => 'RENTRI local unit registration number',
            'helper_text' => 'If the site is registered with RENTRI as a local unit (starts with OP); otherwise leave empty. After creation it changes through «Propose change», approved by the plant',
        ],
        'is_active' => ['label' => 'Active', 'helper_text' => 'Turn off when the site closes: it stays in the history. After creation it changes through «Propose change»'],
    ],
    'sections' => [
        'address' => ['label' => 'Site address', 'heading' => 'Site address'],
    ],
];
