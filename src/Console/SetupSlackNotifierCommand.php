<?php

namespace Ade\BugBell\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SetupSlackNotifierCommand extends Command
{
    protected $signature = 'slack-notifier:setup {--force : Force setup even if already configured}';

    protected $description = 'Setup Slack Notifier package configuration and database';

    public function handle()
    {
        $this->info('🚀 Setting up BugBell...');

        // 1. Ensure SQLite Database Exists
        $this->ensureDatabaseExists();

        // 2. Configure Isolated Connection
        $this->configureIsolatedConnection();

        // 3. Run Migrations
        $this->runMigrations();

        // 4. Seed Default Settings
        $this->seedSettings();

        // 5. Remove legacy auth rows from DB (credentials are env-only)
        $this->purgeAuthSettingsFromDatabase();

        $this->info('✅ BugBell setup completed successfully!');
        $this->info('');
        $this->info('📝 Next steps:');
        $this->info('1. Configure your notification channels via .env or the Settings UI.');
        $this->info('2. Access the dashboard at /bugbell (if enabled).');
    }

    protected function ensureDatabaseExists()
    {
        $this->info('📋 Checking SQLite database...');

        $path = config('bugbell.database.path') ?? storage_path('logs/slack_error_logs.sqlite');
        $directory = dirname($path);

        if (! is_dir($directory)) {
            $this->info("Creating directory: {$directory}");
            mkdir($directory, 0755, true);
        }

        if (! file_exists($path)) {
            $this->info("Creating SQLite database: {$path}");
            touch($path);
        } else {
            $this->info("✓ SQLite database exists at: {$path}");
        }
    }

    protected function configureIsolatedConnection()
    {
        $this->info('🔌 Configuring isolated database connection...');

        $path = config('bugbell.database.path') ?? storage_path('logs/slack_error_logs.sqlite');

        // Dynamically set the database connection for this runtime
        config(['database.connections.ade_bugbell_sqlite' => [
            'driver' => 'sqlite',
            'database' => $path,
            'foreign_key_constraints' => true,
        ]]);
    }

    protected function runMigrations()
    {
        $this->info('🔄 Running migrations on isolated connection...');

        try {
            $migrationPath = __DIR__.'/../database/migrations';

            $this->call('migrate', [
                '--database' => 'ade_bugbell_sqlite',
                '--path' => $migrationPath,
                '--realpath' => true,
                '--force' => true,
            ]);

            $this->info('✓ Migrations executed successfully.');
        } catch (\Exception $e) {
            $this->error('⚠ Migration failed: '.$e->getMessage());
        }
    }

    protected function seedSettings()
    {
        $this->info('🌱 Seeding default configuration settings...');

        try {
            $defaults = [
                // Notifications
                ['group' => 'notifications', 'key' => 'notifications.enabled', 'value' => '1', 'type' => 'boolean'],
                ['group' => 'notifications', 'key' => 'notifications.receivers', 'value' => 'slack', 'type' => 'string'],
                ['group' => 'notifications', 'key' => 'notifications.cooldown_minutes', 'value' => '30', 'type' => 'integer'],

                // Slack
                ['group' => 'slack', 'key' => 'slack.enabled', 'value' => '1', 'type' => 'boolean'],
                ['group' => 'slack', 'key' => 'slack.webhook_url', 'value' => '', 'type' => 'string'],
                ['group' => 'slack', 'key' => 'slack.channel', 'value' => '#general', 'type' => 'string'],
                ['group' => 'slack', 'key' => 'slack.username', 'value' => 'BugBell', 'type' => 'string'],
                ['group' => 'slack', 'key' => 'slack.icon_emoji', 'value' => ':warning:', 'type' => 'string'],

                // Discord
                ['group' => 'discord', 'key' => 'discord.enabled', 'value' => '0', 'type' => 'boolean'],
                ['group' => 'discord', 'key' => 'discord.webhook_url', 'value' => '', 'type' => 'string'],
                ['group' => 'discord', 'key' => 'discord.username', 'value' => 'BugBell', 'type' => 'string'],
                ['group' => 'discord', 'key' => 'discord.avatar_url', 'value' => '', 'type' => 'string'],

                // Telegram
                ['group' => 'telegram', 'key' => 'telegram.enabled', 'value' => '0', 'type' => 'boolean'],
                ['group' => 'telegram', 'key' => 'telegram.bot_token', 'value' => '', 'type' => 'string'],
                ['group' => 'telegram', 'key' => 'telegram.chat_id', 'value' => '', 'type' => 'string'],
                ['group' => 'telegram', 'key' => 'telegram.parse_mode', 'value' => 'HTML', 'type' => 'string'],
                ['group' => 'telegram', 'key' => 'telegram.disable_notification', 'value' => '0', 'type' => 'boolean'],

                // Mail
                ['group' => 'mail', 'key' => 'mail.enabled', 'value' => '0', 'type' => 'boolean'],
                ['group' => 'mail', 'key' => 'mail.to', 'value' => '', 'type' => 'string'],
                ['group' => 'mail', 'key' => 'mail.from', 'value' => '', 'type' => 'string'],
                ['group' => 'mail', 'key' => 'mail.subject_prefix', 'value' => '[BugBell Alert]', 'type' => 'string'],

                // Teams
                ['group' => 'teams', 'key' => 'teams.enabled', 'value' => '0', 'type' => 'boolean'],
                ['group' => 'teams', 'key' => 'teams.webhook_url', 'value' => '', 'type' => 'string'],

                // Error Logging
                ['group' => 'error_logging', 'key' => 'error_logging.enabled', 'value' => '1', 'type' => 'boolean'],
                ['group' => 'error_logging', 'key' => 'error_logging.storage', 'value' => 'sqlite', 'type' => 'string'],
                ['group' => 'error_logging', 'key' => 'error_logging.retention_days', 'value' => '30', 'type' => 'integer'],

                // UI
                ['group' => 'ui', 'key' => 'ui.enabled', 'value' => '1', 'type' => 'boolean'],
                ['group' => 'ui', 'key' => 'ui.route_prefix', 'value' => 'bugbell', 'type' => 'string'],
                ['group' => 'ui', 'key' => 'ui.auth_enabled', 'value' => '1', 'type' => 'boolean'],

                // API
                ['group' => 'api', 'key' => 'api.enabled', 'value' => '1', 'type' => 'boolean'],
                ['group' => 'api', 'key' => 'api.prefix', 'value' => 'api/error-logs', 'type' => 'string'],
                ['group' => 'api', 'key' => 'api.rate_limit', 'value' => '100', 'type' => 'integer'],
            ];

            $pdo = DB::connection('ade_bugbell_sqlite')->getPdo();
            $stmt = $pdo->prepare('INSERT OR IGNORE INTO slack_notifier_settings (`group`, `key`, `value`, `type`, `created_at`, `updated_at`) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)');

            $count = 0;
            foreach ($defaults as $setting) {
                $stmt->execute([
                    $setting['group'],
                    $setting['key'],
                    $setting['value'],
                    $setting['type'],
                ]);
                $count++;
            }

            $this->info("✓ {$count} default settings seeded.");

        } catch (\Exception $e) {
            $this->error('Failed to seed settings: '.$e->getMessage());
        }
    }

    protected function purgeAuthSettingsFromDatabase(): void
    {
        $this->info('🔐 Ensuring auth credentials are env-only...');

        try {
            $deleted = DB::connection('ade_bugbell_sqlite')
                ->table('slack_notifier_settings')
                ->where('key', 'like', 'auth.%')
                ->delete();

            if ($deleted > 0) {
                $this->info("✓ Removed {$deleted} legacy auth setting(s) from database.");
            }
        } catch (\Exception $e) {
            $this->warn('Could not purge auth settings: '.$e->getMessage());
        }
    }
}
