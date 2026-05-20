<?php

use Ade\BugBell\Services\AuthService;

test('authenticate succeeds with env credentials', function () {
    $service = app(AuthService::class);

    $token = $service->authenticate('testadmin', 'test-secret-password');

    expect($token)->toBeString()->not->toBeEmpty();
    expect($service->validateToken($token))->not->toBeFalse();
});

test('authenticate rejects invalid password', function () {
    $service = app(AuthService::class);

    expect($service->authenticate('testadmin', 'wrong'))->toBeFalse();
});

test('auth credentials are not loaded from database settings', function () {
    \Illuminate\Support\Facades\DB::connection('ade_bugbell_sqlite')
        ->table('slack_notifier_settings')
        ->updateOrInsert(
            ['key' => 'auth.password'],
            [
                'group' => 'auth',
                'value' => 'hacked-from-db',
                'type' => 'string',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

    config(['bugbell.auth.password' => 'test-secret-password']);

    $service = app(AuthService::class);

    expect($service->authenticate('testadmin', 'hacked-from-db'))->toBeFalse();
    expect($service->authenticate('testadmin', 'test-secret-password'))->not->toBeFalse();
});
