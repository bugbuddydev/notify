<?php

namespace Ade\BugBell\Tests;

use Ade\BugBell\SlackNotificationServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [SlackNotificationServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('app.env', 'testing');

        $app['config']->set('database.default', 'ade_bugbell_sqlite');
        $app['config']->set('bugbell.enabled', true);
        $app['config']->set('bugbell.database.path', ':memory:');
        $app['config']->set('bugbell.auth.username', 'testadmin');
        $app['config']->set('bugbell.auth.password', 'test-secret-password');
        $app['config']->set('bugbell.auth.jwt_secret', 'test-jwt-secret-key-for-pest');
        $app['config']->set('bugbell.auth.require_jwt_secret_in_production', false);
        $app['config']->set('bugbell.notifications.queue', false);
        $app['config']->set('bugbell.ui.auth_enabled', true);
        $app['config']->set('bugbell.ui.enabled', true);
        $app['config']->set('bugbell.api.enabled', true);

        $app['config']->set('database.connections.ade_bugbell_sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'foreign_key_constraints' => true,
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/src/database/migrations');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaultSettingsIfEmpty();
    }

    protected function seedDefaultSettingsIfEmpty(): void
    {
        $connection = 'ade_bugbell_sqlite';

        if (\Illuminate\Support\Facades\DB::connection($connection)->table('slack_notifier_settings')->exists()) {
            return;
        }

        $defaults = [
            ['group' => 'notifications', 'key' => 'notifications.enabled', 'value' => '1', 'type' => 'boolean'],
            ['group' => 'notifications', 'key' => 'notifications.receivers', 'value' => 'slack', 'type' => 'string'],
            ['group' => 'notifications', 'key' => 'notifications.cooldown_minutes', 'value' => '30', 'type' => 'integer'],
            ['group' => 'slack', 'key' => 'slack.enabled', 'value' => '1', 'type' => 'boolean'],
            ['group' => 'slack', 'key' => 'slack.webhook_url', 'value' => '', 'type' => 'string'],
            ['group' => 'discord', 'key' => 'discord.enabled', 'value' => '0', 'type' => 'boolean'],
            ['group' => 'telegram', 'key' => 'telegram.enabled', 'value' => '0', 'type' => 'boolean'],
            ['group' => 'mail', 'key' => 'mail.enabled', 'value' => '0', 'type' => 'boolean'],
            ['group' => 'teams', 'key' => 'teams.enabled', 'value' => '0', 'type' => 'boolean'],
            ['group' => 'ui', 'key' => 'ui.enabled', 'value' => '1', 'type' => 'boolean'],
            ['group' => 'api', 'key' => 'api.enabled', 'value' => '1', 'type' => 'boolean'],
        ];

        $now = now();
        foreach ($defaults as $setting) {
            \Illuminate\Support\Facades\DB::connection($connection)->table('slack_notifier_settings')->insert([
                ...$setting,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
