<?php

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->connection = 'ade_bugbell_sqlite';
});

describe('Database Connection', function () {

    test('SQLite connection uses in-memory or file database', function () {
        $path = config('bugbell.database.path');
        expect($path)->not->toBeEmpty();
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
        $result = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='slack_error_logs'");
        $table = $result->fetch();

        expect($table)->not->toBeFalse();
        expect($table['name'])->toBe('slack_error_logs');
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

    test('package uses dedicated sqlite connection', function () {
        expect(config('bugbell.database.connection'))->toBe('ade_bugbell_sqlite');
        expect(config('database.connections.ade_bugbell_sqlite.driver'))->toBe('sqlite');
    });

});
