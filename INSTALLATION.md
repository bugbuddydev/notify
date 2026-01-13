# BugBell Installation Guide

## Quick Start

```bash
# 1. Install package
composer require ade/bugbell

# 2. Run setup (creates database & seeds defaults)
php artisan slack-notifier:setup

# 3. Access dashboard
# URL: http://your-app.com/bugbell
# Login: admin / admin
```

---

## Step-by-Step Installation

### Step 1: Install Package

**From Packagist:**
```bash
composer require ade/bugbell
```

**From Local Path (development):**
```json
// composer.json
{
    "repositories": [
        {
            "type": "path",
            "url": "/path/to/bugbell-package"
        }
    ],
    "require": {
        "ade/bugbell": "*"
    }
}
```

### Step 2: Run Setup Command

```bash
php artisan slack-notifier:setup
```

This will:
- Create SQLite database at `storage/logs/slack_error_logs.sqlite`
- Run migrations
- Seed default configuration

### Step 3: Add to Exception Handler

**Laravel 10+** (`app/Exceptions/Handler.php`):
```php
use Ade\BugBell\SlackNotifier;

public function register(): void
{
    $this->reportable(function (Throwable $e) {
        SlackNotifier::ErrorNotify($e);
    });
}
```

**Laravel 8-9** (`app/Exceptions/Handler.php`):
```php
use Ade\BugBell\SlackNotifier;

public function report(Throwable $exception)
{
    SlackNotifier::ErrorNotify($exception);
    parent::report($exception);
}
```

### Step 4: Publish Assets (Required)

To ensure the dashboard works correctly with offline assets, you must publish them:

```bash
php artisan vendor:publish --tag=slack-notifier-assets --force
```

### Step 5: (Optional) Publish Config

```bash
php artisan vendor:publish --tag=slack-notifier-config
```

### Step 6: (Optional) Publish Views

```bash
php artisan vendor:publish --tag=slack-notifier-views
```

---

## Configuration

### Via Dashboard UI

Access settings at: `/bugbell/settings`

### Via Environment Variables

```env
# Master Switch
BUGBELL_ENABLED=true

# Slack
SLACK_ENABLED=true
SLACK_WEBHOOK_URL=https://hooks.slack.com/services/xxx/xxx/xxx
SLACK_CHANNEL=#errors

# Discord
DISCORD_ENABLED=false
DISCORD_WEBHOOK_URL=https://discord.com/api/webhooks/xxx/xxx

# Telegram
TELEGRAM_ENABLED=false
TELEGRAM_BOT_TOKEN=123456789:ABCdefGHIjklMNOpqrsTUVwxyz
TELEGRAM_CHAT_ID=-100123456789

# Email
BUGBELL_MAIL_ENABLED=false
BUGBELL_MAIL_TO=admin@example.com

# Microsoft Teams
TEAMS_ENABLED=false
TEAMS_WEBHOOK_URL=https://outlook.office.com/webhook/xxx

# Auth (change these!)
BUGBELL_AUTH_USERNAME=admin
BUGBELL_AUTH_PASSWORD=your_secure_password

# Storage
BUGBELL_RETENTION_DAYS=30
```

---

## Verification

After installation, verify everything works:

1. **Check Dashboard**: Visit `/bugbell` and login
2. **Test Notification**: Go to Settings → Click "Test" on any channel
3. **Trigger Test Error**:
```php
throw new \Exception('BugBell test error');
```

---

## Troubleshooting

| Issue | Solution |
|-------|----------|
| Dashboard 404 | Check `BUGBELL_UI_ENABLED=true` |
| Login fails | Run `php artisan slack-notifier:setup` |
| No notifications | Verify webhook URL in Settings |
| Database error | Check `storage/logs/` is writable |

---

## Uninstall

```bash
# Remove package
composer remove ade/bugbell

# (Optional) Delete database
rm storage/logs/slack_error_logs.sqlite

# (Optional) Remove published config
rm config/bugbell.php
```
