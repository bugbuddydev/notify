<?php

use Ade\BugBell\Services\AuthService;

test('system log content rejects path traversal', function () {
    $auth = app(AuthService::class);
    $token = $auth->generateToken('testadmin');

    $response = $this->getJson('/api/error-logs/system-logs/..%2F.env', [
        'Authorization' => 'Bearer '.$token,
    ]);

    expect($response->status())->toBeIn([400, 404]);
});

test('dashboard routes redirect to login without token', function () {
    $this->get('/bugbell/settings')
        ->assertRedirect(route('bugbell.login'));
});
