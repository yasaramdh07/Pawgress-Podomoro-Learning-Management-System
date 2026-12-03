<?php

return [
    'seed' => [
        'owner' => [
            'username' => env('SEED_OWNER_USERNAME'),
            'name' => env('SEED_OWNER_NAME'),
            'password' => env('SEED_OWNER_PASSWORD'),
        ],
        'partner' => [
            'username' => env('SEED_PARTNER_USERNAME'),
            'name' => env('SEED_PARTNER_NAME'),
            'password' => env('SEED_PARTNER_PASSWORD'),
        ],
    ],
];
