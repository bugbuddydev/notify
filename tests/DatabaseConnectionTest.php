<?php

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    // Configure isolated connection
    $databasePath = storage_path('logs/slack_error_logs.sqlite');

    Config::set('database.connections.ade_bugbell_sqlite', [
        'driver' => 'sqlite',
        'database' => $databasePath,
        'foreign_key_constraints' => true,
    ]);
});

describe('Database Connection', function () {

    test('SQLite database file exists', function () {
        $path = storage_path('logs/slack_error_logs.sqlite');
        expect(file_exists($path))->toBeTrue('Run php artisan slack-notifier:setup first');
    });

    test('can connect to isolated database', function () {
        $pdo = DB::connection('ade_bugbell_sqlite')->getPdo();
        expect($pdo)->not->toBeNull();
    });

    test('settings table exists', function () {
        $pdo = DB::connection('ade_bugbell_sqlite')->getPdo();
        $result = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='slack_notifier_settings'");
        $table = $result->fetch();

        expect($table)->not->toBeFalse();
        expect($table['name'])->toBe('slack_notifier_settings');
    });

    test('logs table exists', function () {
        $pdo = DB::connection('ade_bugbell_sqlite')->getPdo();
        $result = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='slack_notifier_logs'");
        $table = $result->fetch();

        expect($table)->not->toBeFalse();
        expect($table['name'])->toBe('slack_notifier_logs');
    });

    test('settings table has required columns', function () {
        $pdo = DB::connection('ade_bugbell_sqlite')->getPdo();
        $result = $pdo->query('PRAGMA table_info(slack_notifier_settings)');

        $columns = [];
        while ($row = $result->fetch()) {
            $columns[] = $row['name'];
        }

        expect($columns)->toContain('key');
        expect($columns)->toContain('value');
        expect($columns)->toContain('type');
        expect($columns)->toContain('group');
    });

    test('database is isolated from default connection', function () {
        $defaultConnection = config('database.default');
        $packageConnection = 'ade_bugbell_sqlite';

        expect($packageConnection)->not->toBe($defaultConnection);
    });

});
