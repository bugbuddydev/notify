<?php

return [
    // Master Switch for the Package
    'enabled' => env('BUGBELL_ENABLED', true),

    // Database Configuration for Isolated SQLite Connection
    // This connection is completely separate from your project's database
    'database' => [
        'connection' => 'ade_bugbell_sqlite',
        'path' => env('BUGBELL_DB_PATH', storage_path('logs/slack_error_logs.sqlite')),
        'driver' => 'sqlite',
        'foreign_key_constraints' => env('BUGBELL_DB_FOREIGN_KEYS', true),
    ],

    // Notification Configuration
    'notifications' => [
        'enabled' => env('BUGBELL_NOTIFICATIONS_ENABLED', true),
        'receivers' => env('BUGBELL_RECEIVERS', 'slack'), // Comma-separated: slack,discord,telegram,mail,teams
        'cooldown_minutes' => env('BUGBELL_COOLDOWN_MINUTES', 30),
        'queue' => env('BUGBELL_QUEUE_NOTIFICATIONS', true),
        'queue_connection' => env('BUGBELL_QUEUE_CONNECTION'),
        'queue_name' => env('BUGBELL_QUEUE_NAME'),
    ],

    // Exceptions that should not be logged or notified
    'exceptions' => [
        'ignore' => [
            'Illuminate\Auth\AuthenticationException',
            'Illuminate\Validation\ValidationException',
            'Symfony\Component\HttpKernel\Exception\NotFoundHttpException',
            'Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException',
        ],
        'ignore_http_codes' => [401, 403, 404, 405, 422, 429],
    ],

    // Slack Configuration
    'slack' => [
        'enabled' => env('SLACK_ENABLED', true),
        'webhook_url' => env('SLACK_WEBHOOK_URL'),
        'channel' => env('SLACK_CHANNEL', '#general'),
        'username' => env('SLACK_USERNAME', 'BugBell'),
        'icon_emoji' => env('SLACK_ICON_EMOJI', ':warning:'),
    ],

    // Discord Configuration
    'discord' => [
        'enabled' => env('DISCORD_ENABLED', false),
        'webhook_url' => env('DISCORD_WEBHOOK_URL'),
        'username' => env('DISCORD_USERNAME', 'BugBell'),
        'avatar_url' => env('DISCORD_AVATAR_URL'),
    ],

    // Telegram Configuration
    'telegram' => [
        'enabled' => env('TELEGRAM_ENABLED', false),
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        'parse_mode' => env('TELEGRAM_PARSE_MODE', 'HTML'), // HTML or Markdown
        'disable_notification' => env('TELEGRAM_DISABLE_NOTIFICATION', false),
    ],

    // Email Configuration
    'mail' => [
        'enabled' => env('BUGBELL_MAIL_ENABLED', false),
        'to' => env('BUGBELL_MAIL_TO'),
        'from' => env('BUGBELL_MAIL_FROM'),
        'subject_prefix' => env('BUGBELL_MAIL_SUBJECT_PREFIX', '[BugBell Alert]'),
    ],

    // Microsoft Teams Configuration
    'teams' => [
        'enabled' => env('TEAMS_ENABLED', false),
        'webhook_url' => env('TEAMS_WEBHOOK_URL'),
    ],

    // API Configuration
    'api' => [
        'enabled' => env('BUGBELL_API_ENABLED', true),
        'prefix' => env('BUGBELL_API_PREFIX', 'api/error-logs'),
        'rate_limit' => env('BUGBELL_API_RATE_LIMIT', 100),
    ],

    // UI Dashboard Configuration
    'ui' => [
        'enabled' => env('BUGBELL_UI_ENABLED', true),
        'route_prefix' => env('BUGBELL_UI_PREFIX', 'bugbell'),
        'auth_enabled' => env('BUGBELL_AUTH_ENABLED', true),
    ],

    // Authentication (env only — never stored in the settings database)
    'auth' => [
        'username' => env('BUGBELL_AUTH_USERNAME', 'admin'),
        'password' => env('BUGBELL_AUTH_PASSWORD', 'admin'),
        'jwt_secret' => env('BUGBELL_JWT_SECRET'),
        'require_jwt_secret_in_production' => env('BUGBELL_REQUIRE_JWT_SECRET', true),
        'session_timeout' => env('BUGBELL_SESSION_TIMEOUT', 120), // minutes
        'max_attempts' => env('BUGBELL_MAX_LOGIN_ATTEMPTS', 5),
        'decay_minutes' => env('BUGBELL_LOGIN_DECAY_MINUTES', 1),
    ],

    // Error Logging Configuration
    'error_logging' => [
        'enabled' => env('BUGBELL_LOGGING_ENABLED', true),
        'storage' => env('BUGBELL_STORAGE', 'sqlite'), // sqlite or redis
        'retention_days' => env('BUGBELL_RETENTION_DAYS', 30),
        'max_entries' => env('BUGBELL_MAX_ENTRIES', 10000),
    ],

    // Security Configuration
    'security' => [
        'scrub_fields' => ['password', 'token', 'secret', 'api_key', 'authorization', 'password_confirmation'],
        'scrub_headers' => ['authorization', 'cookie', 'x-api-key', 'x-auth-token'],
        'encrypt_storage' => env('BUGBELL_ENCRYPT_STORAGE', true),
    ],
];
