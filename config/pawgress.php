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
        'timeout_seconds' => (int) env('GEMINI_TIMEOUT_SECONDS', 60),
        'daily_limit' => (int) env('GEMINI_DAILY_LIMIT', 25),
        'context_max_chars' => 6000,
        'history_turns' => 10,
    ],

    'push' => [
        'vapid' => [
            'public_key' => env('VAPID_PUBLIC_KEY'),
            'private_key' => env('VAPID_PRIVATE_KEY'),
            'subject' => env('VAPID_SUBJECT'),
        ],

        'allowed_host_suffixes' => array_values(array_filter(array_merge([
            'fcm.googleapis.com',
            'android.googleapis.com',
            'push.services.mozilla.com',
            'push.apple.com',
            'notify.windows.com',
        ], array_map('trim', explode(',', (string) env('PUSH_EXTRA_HOSTS', '')))))),

        'max_devices_per_user' => 10,
        'connect_timeout_seconds' => 3,
        'timeout_seconds' => 5,
        'body_max_chars' => 120,

        'ttl' => [
            'alert' => 86400,
            'message' => 86400,
            'task_deadline' => 21600,
            'timer' => 120,
            'agenda' => 1800,
            'test' => 120,
        ],

        'urgency' => [
            'alert' => 'high',
            'message' => 'normal',
            'task_deadline' => 'normal',
            'timer' => 'high',
            'agenda' => 'normal',
            'test' => 'normal',
        ],

        'defaults' => [
            'alert' => true,
            'message' => true,
            'task_deadline' => true,
            'timer' => true,
            'agenda' => false,
            'deadline_evening' => true,
            'deadline_2h' => true,
            'deadline_morning' => false,
            'quiet_enabled' => true,
            'quiet_start' => '22:00',
            'quiet_end' => '06:00',
            'hide_preview' => false,
        ],
    ],
];
