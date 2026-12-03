<?php

return [
    'weekly_goal_minutes' => 300,
    'long_break_every' => 4,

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
