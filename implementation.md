# BugBell Laravel Package - Implementation Documentation

## Overview

**Package Name:** `ade/bugbell`  
**Type:** Laravel Library  
**PHP Version:** ^8.1  
**Laravel Support:** 8.x, 9.x, 10.x, 11.x, 12.x

BugBell is a comprehensive Laravel package for error notification and logging with a built-in web dashboard. It supports multiple notification channels including **Slack**, **Email**, **Discord**, **Microsoft Teams**, and **Telegram**, with error persistence in SQLite or Redis.

---

## Architecture

```
┌─────────────────────────────────────────────────────────────────────┐
│                      SlackNotificationServiceProvider               │
│  (Registers services, middleware, routes, configurations)           │
└─────────────────────────────────────────────────────────────────────┘
                                    │
        ┌───────────────────────────┼───────────────────────────┐
        ▼                           ▼                           ▼
┌───────────────┐         ┌─────────────────┐         ┌─────────────────┐
│ SlackNotifier │         │   ErrorLogger   │         │   Controllers   │
│ (Entry Point) │         │  (Deprecated)   │         │ (API & UI)      │
└───────────────┘         └─────────────────┘         └─────────────────┘
        │                           │                           │
        ▼                           ▼                           ▼
┌───────────────────────────────────────────────────────────────────────┐
│                              Services Layer                           │
│  ┌─────────────────────┐  ┌──────────────────┐  ┌─────────────────┐  │
│  │ NotificationService │  │  ErrorLogService │  │   AuthService   │  │
│  │ (Slack/Mail/Discord │  │ (CRUD Operations)│  │  (JWT Auth)     │  │
│  │  /Teams/Telegram)   │  │                  │  │                 │  │
│  └─────────────────────┘  └──────────────────┘  └─────────────────┘  │
└───────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌───────────────────────────────────────────────────────────────────────┐
│                            Repository Layer                           │
│  ┌─────────────────────────────┐  ┌─────────────────────────────┐    │
│  │  SqliteErrorLogRepository   │  │   RedisErrorLogRepository   │    │
│  │  (Isolated SQLite DB)       │  │   (Redis Storage)           │    │
│  └─────────────────────────────┘  └─────────────────────────────┘    │
│                    ▲                              ▲                   │
│                    └──────────────────────────────┘                   │
│                           ErrorLogRepositoryInterface                 │
└───────────────────────────────────────────────────────────────────────┘
```

---

## Core Components

### 1. Service Provider

**File:** `src/SlackNotificationServiceProvider.php`

The main service provider that orchestrates the entire package:

- **Registration**: Binds repository interface to concrete implementations (SQLite/Redis)
- **Boot Process**:
  - Configures isolated SQLite connection (`ade_bugbell_sqlite`)
  - Loads settings from database into config
  - Registers middleware aliases (`slack-notifier.auth`, `slack-notifier.jwt`)
  - Publishes config, views, and resources
  - Registers console commands
  - Sets up API and UI routes

### 2. SlackNotifier

**File:** `src/SlackNotifier.php`

The main entry point for error notification:

```php
SlackNotifier::ErrorNotify($exception);
```

**Features:**
- Logs error to storage via `ErrorLogService`
- Implements notification cooldown to prevent spam
- Creates unique error fingerprints (message + file + line)
- Caches cooldown state using Laravel Cache

### 3. ErrorLogger (Deprecated)

**File:** `src/ErrorLogger.php`

A legacy facade that delegates all operations to `ErrorLogService`. Kept for backward compatibility.

---

## Services

### NotificationService

**File:** `src/Services/NotificationService.php`

Handles multi-channel notifications:

| Channel | Method | Config Key | Webhook/Token Required |
|---------|--------|------------|------------------------|
| Slack | `notifySlack()` | `slack.webhook_url` | Webhook URL |
| Email | `notifyMail()` | `mail.to` | No |
| Discord | `notifyDiscord()` | `discord.webhook_url` | Webhook URL |
| Teams | `notifyTeams()` | `teams.webhook_url` | Webhook URL |
| Telegram | `notifyTelegram()` | `telegram.bot_token` | Bot Token + Chat ID |

**Payload Formats:**
- **Slack**: Block Kit format with sections
- **Discord**: Embedded messages with color coding
- **Teams**: MessageCard format
- **Telegram**: HTML or Markdown with emoji support

### ErrorLogService

**File:** `src/Services/ErrorLogService.php`

Core service for error logging operations:

**Key Methods:**
- `logError(Throwable, array $context)` - Store error with request context
- `getRecentErrors(hours, limit, search, file)` - Query recent errors
- `getPaginatedErrors(page, perPage, hours, search)` - Paginated results
- `getErrorCounts(hours)` - Group errors by message
- `getTopErrors(hours, limit)` - Most frequent errors
- `clearOldLogs(days)` - Retention cleanup
- `getErrorRate(hours)` - Errors per hour

**Data Scrubbing:**
- Automatically redacts sensitive fields from request data and headers
- Configurable via `security.scrub_fields` and `security.scrub_headers`

### AuthService

**File:** `src/Services/AuthService.php`

JWT-based authentication for API access using `firebase/php-jwt`.

---

## Repositories

### Repository Interface

**File:** `src/Repositories/Contracts/ErrorLogRepositoryInterface.php`

```php
interface ErrorLogRepositoryInterface
{
    public function create(array $errorData): bool;
    public function findById(string $id): ?array;
    public function getRecent(int $hours, int $limit, ?string $search, ?string $file): array;
    public function getPaginated(int $page, int $perPage, int $hours, ?string $search): array;
    public function search(string $query, int $limit): array;
    public function getCount(int $hours): int;
    public function getTopErrors(int $hours, int $limit): array;
    public function getLastError(): ?array;
    public function getErrorCounts(int $hours): array;
    public function deleteOld(int $days): int;
    public function deleteAll(): bool;
    public function getTotalCount(): int;
}
```

### SqliteErrorLogRepository

**File:** `src/Repositories/SqliteErrorLogRepository.php`

**Features:**
- Uses isolated SQLite connection (`ade_bugbell_sqlite`)
- Completely independent from the project's main database
- Implements data encryption for sensitive fields
- Handles table creation automatically

### RedisErrorLogRepository

**File:** `src/Repositories/RedisErrorLogRepository.php`

Alternative storage using Redis with configurable prefix and connection.

---

## Controllers

### ErrorLogController

**File:** `src/Controllers/ErrorLogController.php`

API endpoints for error management:

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/log` | POST | Log an error via API |
| `/recent` | GET | Get recent errors |
| `/paginated` | GET | Get paginated errors |
| `/error/{id}` | GET | Get error by ID |
| `/search` | GET | Search errors |
| `/stats` | GET | Get statistics |
| `/stats/hourly` | GET | Hourly breakdown |
| `/stats/top-errors` | GET | Most frequent errors |
| `/analytics` | GET | Analytics data |
| `/clear-logs` | POST | Clear old logs |
| `/clear-all-logs` | DELETE | Clear all logs |
| `/export/analytics` | GET | Export analytics |
| `/export/all` | GET | Export all data |
| `/system-info` | GET | System information |

### AuthApiController

**File:** `src/Controllers/AuthApiController.php`

JWT authentication endpoints:

- `POST /auth/login` - Authenticate and get JWT
- `POST /auth/validate` - Validate JWT token
- `POST /auth/refresh` - Refresh JWT token
- `POST /auth/logout` - Invalidate token

### UIController

**File:** `src/Controllers/UIController.php`

Renders Blade views for the web dashboard:

- `showLogin()` - Login page
- `showDashboard()` - Main dashboard
- `showErrorsPage()` - Error listing
- `showSettingsPage()` - Settings management
- `showProfilePage()` - User profile

### SettingsController

**File:** `src/Controllers/SettingsController.php`

Manages package settings stored in SQLite:

- `GET /settings` - Retrieve all settings
- `POST /settings` - Update settings
- `POST /settings/test-notification` - Test notification channels

---

## Middleware

### AuthMiddleware

**File:** `src/Middleware/AuthMiddleware.php`

Session-based authentication for web routes.

### JwtAuthMiddleware

**File:** `src/Middleware/JwtAuthMiddleware.php`

JWT token validation for API routes.

---

## Configuration

**File:** `src/helpers/config/bugbell.php`

```php
return [
    // Master Switch
    'enabled' => env('BUGBELL_ENABLED', true),
    
    // Isolated Database Configuration
    'database' => [
        'connection' => 'ade_bugbell_sqlite',
        'path' => env('BUGBELL_DB_PATH', storage_path('logs/slack_error_logs.sqlite')),
    ],

    // Notification Configuration
    'notifications' => [
        'enabled' => env('BUGBELL_NOTIFICATIONS_ENABLED', true),
        'receivers' => env('BUGBELL_RECEIVERS', 'slack'), // slack,discord,telegram,mail,teams
        'cooldown_minutes' => env('BUGBELL_COOLDOWN_MINUTES', 30),
    ],

    // Slack Configuration
    'slack' => [
        'enabled' => env('SLACK_ENABLED', true),
        'webhook_url' => env('SLACK_WEBHOOK_URL'),
        'channel' => env('SLACK_CHANNEL', '#general'),
        'username' => env('SLACK_USERNAME', 'BugBell'),
    ],

    // Discord Configuration
    'discord' => [
        'enabled' => env('DISCORD_ENABLED', false),
        'webhook_url' => env('DISCORD_WEBHOOK_URL'),
    ],

    // Telegram Configuration
    'telegram' => [
        'enabled' => env('TELEGRAM_ENABLED', false),
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        'parse_mode' => env('TELEGRAM_PARSE_MODE', 'HTML'),
    ],

    // Email Configuration
    'mail' => [
        'enabled' => env('BUGBELL_MAIL_ENABLED', false),
        'to' => env('BUGBELL_MAIL_TO'),
    ],

    // Microsoft Teams Configuration
    'teams' => [
        'enabled' => env('TEAMS_ENABLED', false),
        'webhook_url' => env('TEAMS_WEBHOOK_URL'),
    ],

    // API & UI Configuration
    'api' => ['enabled' => true, 'prefix' => 'api/error-logs'],
    'ui' => ['enabled' => true, 'route_prefix' => 'bugbell'],
    
    // Error Logging
    'error_logging' => [
        'enabled' => true,
        'storage' => env('BUGBELL_STORAGE', 'sqlite'), // sqlite or redis
        'retention_days' => env('BUGBELL_RETENTION_DAYS', 30),
    ],
];
```

> **Note:** The package uses an **isolated SQLite connection** (`ade_bugbell_sqlite`) that is completely separate from your project's database.

---

## Views (Blade Templates)

### Layout Files

- `layouts/app.blade.php` - Main layout
- `layouts/auth.blade.php` - Authentication layout
- `layouts/sidebar.blade.php` - Sidebar navigation

### Pages

| View | Purpose |
|------|---------|
| `dashboard.blade.php` | Main dashboard with statistics |
| `errors.blade.php` | Error listing and details |
| `analytics.blade.php` | Analytics charts and reports |
| `settings.blade.php` | Package configuration |
| `profile.blade.php` | User profile management |
| `login.blade.php` | Login form |

### Components

- `components/breadcrumb.blade.php` - Breadcrumb navigation
- `emails/error.blade.php` - Error notification email template

---

## Database

### Tables

**Table:** `slack_notifier_logs`

| Column | Type | Description |
|--------|------|-------------|
| id | string | Unique error ID |
| message | text | Error message |
| code | integer | Error code |
| file | text | File path |
| line | integer | Line number |
| trace | text | Stack trace |
| request_uri | string | Request URI |
| request_method | string | HTTP method |
| request_data | json | Request body (scrubbed) |
| headers | json | Request headers (scrubbed) |
| user_id | integer | Authenticated user ID |
| user_agent | string | Browser/client info |
| ip_address | string | Client IP |
| context | json | Additional context |
| occurred_at | datetime | When error occurred |
| created_at | datetime | Record creation time |

**Table:** `slack_notifier_settings`

Stores package configuration key-value pairs.

---

## Routes

### API Routes (Prefix: `api/error-logs`)

Protected by JWT middleware (`slack-notifier.jwt`).

### UI Routes (Prefix: `bugbell`)

Web routes for the dashboard, managed by JavaScript for authentication.

---

## Installation & Setup

```bash
# Install package
composer require ade/bugbell

# Publish config
php artisan vendor:publish --tag=slack-notifier-config

# Run setup (creates SQLite database)
php artisan slack-notifier:setup
```

---

## Usage Examples

### Basic Error Notification

```php
use Ade\BugBell\SlackNotifier;

// Automatic notification on exception
SlackNotifier::ErrorNotify($exception);
```

### Manual Error Logging

```php
use Ade\BugBell\ErrorLogger;

$logger = new ErrorLogger();
$logger->logError($exception, ['custom' => 'context']);
```

### Custom Slack Message

```php
use Ade\BugBell\SlackNotifier;

$notifier = new SlackNotifier();
$notifier->notify([
    'text' => 'Custom message',
    'blocks' => [...]
], $webhookUrl);
```

---

## Security Features

1. **Isolated Database**: Uses separate SQLite connection to avoid conflicts
2. **Data Scrubbing**: Automatic redaction of sensitive fields
3. **JWT Authentication**: Secure API access
4. **Encryption**: Sensitive fields encrypted at rest
5. **Rate Limiting**: API throttling support
6. **Notification Cooldown**: Prevents notification spam

---

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `BUGBELL_ENABLED` | true | Master package switch |
| `BUGBELL_DB_PATH` | storage/logs/slack_error_logs.sqlite | SQLite database path |
| `BUGBELL_NOTIFICATIONS_ENABLED` | true | Enable notifications |
| `BUGBELL_RECEIVERS` | slack | Comma-separated channels (slack,discord,telegram,mail,teams) |
| `BUGBELL_COOLDOWN_MINUTES` | 30 | Notification cooldown |
| **Slack** | | |
| `SLACK_ENABLED` | true | Enable Slack |
| `SLACK_WEBHOOK_URL` | null | Slack Incoming Webhook URL |
| `SLACK_CHANNEL` | #general | Target channel |
| **Discord** | | |
| `DISCORD_ENABLED` | false | Enable Discord |
| `DISCORD_WEBHOOK_URL` | null | Discord Webhook URL |
| **Telegram** | | |
| `TELEGRAM_ENABLED` | false | Enable Telegram |
| `TELEGRAM_BOT_TOKEN` | null | Bot token from @BotFather |
| `TELEGRAM_CHAT_ID` | null | Target chat/group/channel ID |
| `TELEGRAM_PARSE_MODE` | HTML | Message format (HTML or Markdown) |
| **Email** | | |
| `BUGBELL_MAIL_ENABLED` | false | Enable email notifications |
| `BUGBELL_MAIL_TO` | null | Recipient email address |
| **Teams** | | |
| `TEAMS_ENABLED` | false | Enable Microsoft Teams |
| `TEAMS_WEBHOOK_URL` | null | Teams Incoming Webhook URL |
| **Storage** | | |
| `BUGBELL_STORAGE` | sqlite | Storage type (sqlite or redis) |
| `BUGBELL_RETENTION_DAYS` | 30 | Log retention period |

---

## Telegram Setup

1. Create a bot via [@BotFather](https://t.me/botfather) → `/newbot`
2. Copy the bot token
3. Add bot to your group/channel or get your user chat ID
4. Get chat ID by sending a message and visiting: `https://api.telegram.org/bot<TOKEN>/getUpdates`
5. Set environment variables:

```env
TELEGRAM_ENABLED=true
TELEGRAM_BOT_TOKEN=123456789:ABCdefGHIjklMNOpqrsTUVwxyz
TELEGRAM_CHAT_ID=-100123456789
```
