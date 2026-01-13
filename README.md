# BugBell - Laravel Error Notification Package

A Laravel package for sending error notifications to multiple channels (Slack, Discord, Telegram, Email, Microsoft Teams) with built-in error logging and a web dashboard.

## Features

- **Multi-Channel Notifications**: Slack, Discord, Telegram, Email, Microsoft Teams
- **Error Logging**: Store errors in SQLite or Redis for analysis
- **Web Dashboard**: Admin UI to view error logs, statistics, and configure settings
- **Database Isolation**: Uses separate SQLite database - won't interfere with your project
- **Configurable**: Environment variables + Settings UI
- **JWT Authentication**: Secure access to API and dashboard
- **Retention**: Automatic cleanup of old error logs

## Installation

```bash
# 1. Install the package
composer require ade/bugbell

# 2. Run the setup command (creates database, tables, and seeds defaults)
php artisan slack-notifier:setup

# 3. Publish Assets (Required for UI)
php artisan vendor:publish --tag=slack-notifier-assets --force

# 4. (Optional) Publish config for customization
php artisan vendor:publish --tag=slack-notifier-config
```

That's it! The dashboard is now available at `/bugbell`

**Default Login:** `admin` / `admin` (change via Settings UI or .env)

## Configuration

All settings can be configured via the web dashboard at `/bugbell/settings` or environment variables:

### Environment Variables

```env
# Master Switch
BUGBELL_ENABLED=true

# Notification Channels (comma-separated: slack,discord,telegram,mail,teams)
BUGBELL_RECEIVERS=slack
BUGBELL_COOLDOWN_MINUTES=30

# Slack
SLACK_ENABLED=true
SLACK_WEBHOOK_URL=https://hooks.slack.com/services/xxx/xxx/xxx
SLACK_CHANNEL=#errors
SLACK_USERNAME=BugBell

# Discord
DISCORD_ENABLED=false
DISCORD_WEBHOOK_URL=https://discord.com/api/webhooks/xxx/xxx

# Telegram
TELEGRAM_ENABLED=false
TELEGRAM_BOT_TOKEN=123456789:ABCdefGHIjklMNOpqrsTUVwxyz
TELEGRAM_CHAT_ID=-100123456789
TELEGRAM_PARSE_MODE=HTML

# Email
BUGBELL_MAIL_ENABLED=false
BUGBELL_MAIL_TO=admin@example.com

# Microsoft Teams
TEAMS_ENABLED=false
TEAMS_WEBHOOK_URL=https://outlook.office.com/webhook/xxx

# Authentication
BUGBELL_AUTH_USERNAME=admin
BUGBELL_AUTH_PASSWORD=your_secure_password
BUGBELL_JWT_SECRET=your_jwt_secret
BUGBELL_SESSION_TIMEOUT=120

# Storage & Retention
BUGBELL_STORAGE=sqlite
BUGBELL_RETENTION_DAYS=30
BUGBELL_DB_PATH=  # Defaults to storage/logs/slack_error_logs.sqlite

# UI & API
BUGBELL_UI_ENABLED=true
BUGBELL_UI_PREFIX=bugbell
BUGBELL_API_ENABLED=true
BUGBELL_API_PREFIX=api/error-logs
```

## Database Isolation

🔒 **The package uses a completely isolated SQLite connection:**

- ✅ Connection name: `ade_bugbell_sqlite`
- ✅ Database file: `storage/logs/slack_error_logs.sqlite`
- ✅ **Will NOT interfere** with your MySQL/PostgreSQL/etc database
- ✅ No need to run `php artisan migrate` - handled automatically
- ✅ Settings stored in SQLite, not config files

## Usage

### Automatic Error Notification

Add to your `app/Exceptions/Handler.php`:

```php
use Ade\BugBell\SlackNotifier;

public function report(Throwable $exception)
{
    SlackNotifier::ErrorNotify($exception);
    parent::report($exception);
}
```

### Manual Error Logging

```php
use Ade\BugBell\SlackNotifier;

try {
    // Your code
} catch (Exception $e) {
    SlackNotifier::ErrorNotify($e);
}
```

## Web Dashboard

Access at: `http://your-app.com/bugbell`

### Features
- Real-time error statistics
- Error distribution charts
- Searchable error logs
- Settings management for all channels
- Test notification buttons

### Authentication
- Default: `admin` / `admin`
- Change via Settings UI or environment variables
- JWT-based API authentication

## Telegram Setup

1. Create a bot via [@BotFather](https://t.me/botfather) → `/newbot`
2. Copy the bot token
3. Add bot to your group/channel
4. Get chat ID: `https://api.telegram.org/bot<TOKEN>/getUpdates`
5. Configure:
```env
TELEGRAM_ENABLED=true
TELEGRAM_BOT_TOKEN=your_bot_token
TELEGRAM_CHAT_ID=your_chat_id
```

## API Endpoints

All API routes are prefixed with `/api/error-logs` and require JWT authentication.

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/auth/login` | POST | Get JWT token |
| `/recent` | GET | Recent errors |
| `/paginated` | GET | Paginated errors |
| `/stats` | GET | Error statistics |
| `/settings` | GET/POST | Get/Update settings |
| `/settings/test-notification` | POST | Test a channel |

## Error Data Structure

Each logged error contains:
- `id` - Unique identifier
- `message` - Error message
- `file` / `line` - Location
- `trace` - Stack trace
- `request_uri` / `request_method`
- `request_data` / `headers` (sensitive fields redacted)
- `user_id` / `ip_address` / `user_agent`
- `occurred_at` / `created_at`

## Customization

### Publish Views
```bash
php artisan vendor:publish --tag=slack-notifier-views
```
Views published to: `resources/views/vendor/slack-notifier/`

### Custom Error Handler
```php
use Ade\BugBell\Services\ErrorLogService;

class CustomErrorLogger extends ErrorLogService
{
    protected function prepareErrorData(Throwable $exception, array $context = [])
    {
        $data = parent::prepareErrorData($exception, $context);
        $data['custom_field'] = 'custom_value';
        return $data;
    }
}
```

## Troubleshooting

| Issue | Solution |
|-------|----------|
| Dashboard not accessible | Check `BUGBELL_UI_ENABLED=true` |
| Errors not logged | Check `BUGBELL_ENABLED=true` |
| Notifications not sent | Verify webhook/token in Settings |
| Login fails | Run `php artisan slack-notifier:setup` to reset defaults |

## License

MIT License - see [LICENSE](LICENSE)
