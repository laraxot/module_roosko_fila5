<?php

declare(strict_types=1);

return [
    'title' => 'Roosko — sign in',
    'heading' => 'Plant waste management',
    'intro' => 'Choose the area to sign in to with the credentials the plant gave you.',
    'plant' => [
        // il titolo della scelta e' il nome dell'area: roosko::module.panels.{admin,customer}, lo stesso del login
        'description' => 'Yard, acceptance, processing, shipments, registers and RENTRI.',
    ],
    'customer' => [
        // il titolo della scelta e' il nome dell'area: roosko::module.panels.{admin,customer}, lo stesso del login
        'description' => 'Your sites, deliveries and waste forms.',
    ],
    'footer' => 'Restricted access. For a new account contact the plant\'s acceptance office.',
];
