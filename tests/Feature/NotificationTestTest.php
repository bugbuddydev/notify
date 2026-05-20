<?php

use Ade\BugBell\Services\AuthService;

test('test notification returns 422 when webhook missing', function () {
    $auth = app(AuthService::class);
    $token = $auth->generateToken('testadmin');

    $response = $this->postJson('/api/error-logs/settings/test-notification', [
        'receiver' => 'slack',
    ], [
        'Authorization' => 'Bearer '.$token,
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
        ]);
    expect($response->json('message'))->toContain('webhook');
});

test('protected settings endpoint requires jwt', function () {
    $this->getJson('/api/error-logs/settings')
        ->assertStatus(401);
});
