<?php

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $databasePath = storage_path('logs/slack_error_logs.sqlite');

    Config::set('database.connections.ade_bugbell_sqlite', [
        'driver' => 'sqlite',
        'database' => $databasePath,
        'foreign_key_constraints' => true,
    ]);

    $this->connection = 'ade_bugbell_sqlite';
    $this->table = 'slack_notifier_settings';
});

describe('Settings Storage', function () {

    test('default settings are seeded', function () {
        $count = DB::connection($this->connection)
            ->table($this->table)
            ->count();

        expect($count)->toBeGreaterThan(0);
    });

    test('notification settings exist', function () {
        $setting = DB::connection($this->connection)
            ->table($this->table)
            ->where('key', 'notifications.enabled')
            ->first();

        expect($setting)->not->toBeNull();
    });

    test('Slack settings exist', function () {
        $setting = DB::connection($this->connection)
            ->table($this->table)
            ->where('key', 'slack.enabled')
            ->first();

        expect($setting)->not->toBeNull();
    });

    test('Telegram settings exist', function () {
        $setting = DB::connection($this->connection)
            ->table($this->table)
            ->where('key', 'telegram.enabled')
            ->first();

        expect($setting)->not->toBeNull();
    });

    test('Discord settings exist', function () {
        $setting = DB::connection($this->connection)
            ->table($this->table)
            ->where('key', 'discord.enabled')
            ->first();

        expect($setting)->not->toBeNull();
    });

    test('Mail settings exist', function () {
        $setting = DB::connection($this->connection)
            ->table($this->table)
            ->where('key', 'mail.enabled')
            ->first();

        expect($setting)->not->toBeNull();
    });

    test('Teams settings exist', function () {
        $setting = DB::connection($this->connection)
            ->table($this->table)
            ->where('key', 'teams.enabled')
            ->first();

        expect($setting)->not->toBeNull();
    });

    test('auth settings exist', function () {
        $setting = DB::connection($this->connection)
            ->table($this->table)
            ->where('key', 'auth.username')
            ->first();

        expect($setting)->not->toBeNull();
    });

    test('UI settings exist', function () {
        $setting = DB::connection($this->connection)
            ->table($this->table)
            ->where('key', 'ui.enabled')
            ->first();

        expect($setting)->not->toBeNull();
    });

    test('settings have correct structure', function () {
        $setting = DB::connection($this->connection)
            ->table($this->table)
            ->first();

        expect($setting)->not->toBeNull();
        expect($setting)->toHaveProperty('key');
        expect($setting)->toHaveProperty('value');
        expect($setting)->toHaveProperty('type');
        expect($setting)->toHaveProperty('group');
    });

    test('all 5 notification channel groups exist', function () {
        $groups = DB::connection($this->connection)
            ->table($this->table)
            ->select('group')
            ->distinct()
            ->pluck('group')
            ->toArray();

        expect($groups)->toContain('slack');
        expect($groups)->toContain('discord');
        expect($groups)->toContain('telegram');
        expect($groups)->toContain('mail');
        expect($groups)->toContain('teams');
    });

});

describe('Settings CRUD', function () {

    test('can update a setting', function () {
        $originalValue = DB::connection($this->connection)
            ->table($this->table)
            ->where('key', 'notifications.cooldown_minutes')
            ->value('value');

        DB::connection($this->connection)
            ->table($this->table)
            ->where('key', 'notifications.cooldown_minutes')
            ->update(['value' => '45']);

        $newValue = DB::connection($this->connection)
            ->table($this->table)
            ->where('key', 'notifications.cooldown_minutes')
            ->value('value');

        expect($newValue)->toBe('45');

        // Restore
        DB::connection($this->connection)
            ->table($this->table)
            ->where('key', 'notifications.cooldown_minutes')
            ->update(['value' => $originalValue]);
    });

    test('can insert new setting', function () {
        $testKey = 'test.setting_'.time();

        DB::connection($this->connection)
            ->table($this->table)
            ->insert([
                'key' => $testKey,
                'value' => 'test_value',
                'type' => 'string',
                'group' => 'test',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $setting = DB::connection($this->connection)
            ->table($this->table)
            ->where('key', $testKey)
            ->first();

        expect($setting)->not->toBeNull();
        expect($setting->value)->toBe('test_value');

        // Cleanup
        DB::connection($this->connection)
            ->table($this->table)
            ->where('key', $testKey)
            ->delete();
    });

    test('settings type field is used correctly', function () {
        $booleanSetting = DB::connection($this->connection)
            ->table($this->table)
            ->where('key', 'notifications.enabled')
            ->first();

        expect($booleanSetting->type)->toBe('boolean');

        $integerSetting = DB::connection($this->connection)
            ->table($this->table)
            ->where('key', 'notifications.cooldown_minutes')
            ->first();

        expect($integerSetting->type)->toBe('integer');
    });

});
