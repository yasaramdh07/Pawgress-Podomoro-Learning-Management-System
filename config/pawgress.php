<?php

return [
    'weekly_goal_minutes' => 300,
    'long_break_every' => 4,

    'xp_per_level' => 250,
    'xp_per_focus_minute' => 1,
    'xp_per_task_completed' => 10,
    'xp_streak_bonus' => 10,
    'streak_bonus_min_days' => 3,
    'streak_active_min_minutes' => 25,

    'factory_reset_pin_hash' => env('FACTORY_RESET_PIN_HASH'),
    'backup_keep_count' => 5,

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

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL'),
        'endpoint' => env('GEMINI_API_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout_seconds' => (int) env('GEMINI_TIMEOUT_SECONDS', 25),
        'daily_limit' => (int) env('GEMINI_DAILY_LIMIT', 25),
        'context_max_chars' => 6000,
        'history_turns' => 10,
    ],
];
