<?php

use Ade\BugBell\Services\AuthService;

beforeEach(function () {
    $this->config = config('bugbell') ?? [];
    $this->authService = new AuthService;
});

describe('Auth Configuration', function () {

    test('auth configuration exists', function () {
        expect($this->config)->toHaveKey('auth');
        expect($this->config['auth'])->toHaveKey('username');
        expect($this->config['auth'])->toHaveKey('password');
    });

    test('auth has JWT secret configuration', function () {
        expect($this->config['auth'])->toHaveKey('jwt_secret');
    });

    test('auth has session timeout configuration', function () {
        expect($this->config['auth'])->toHaveKey('session_timeout');
        expect($this->config['auth']['session_timeout'])->toBeInt();
    });

    test('auth has rate limiting configuration', function () {
        expect($this->config['auth'])->toHaveKey('max_attempts');
        expect($this->config['auth'])->toHaveKey('decay_minutes');
    });

    test('UI auth enabled configuration exists', function () {
        expect($this->config['ui'])->toHaveKey('auth_enabled');
    });

    test('default credentials are set', function () {
        expect($this->config['auth']['username'])->not->toBeNull();
        expect($this->config['auth']['password'])->not->toBeNull();
    });

});

describe('AuthService', function () {

    test('can be instantiated', function () {
        expect($this->authService)->toBeInstanceOf(AuthService::class);
    });

    test('has required methods', function () {
        expect(method_exists($this->authService, 'authenticate'))->toBeTrue();
        expect(method_exists($this->authService, 'generateToken'))->toBeTrue();
        expect(method_exists($this->authService, 'validateToken'))->toBeTrue();
        expect(method_exists($this->authService, 'refreshToken'))->toBeTrue();
    });

    test('token generation works', function () {
        $token = $this->authService->generateToken('testuser');

        expect($token)->toBeString();
        expect($token)->not->toBeEmpty();
    });

    test('generated token can be validated', function () {
        $token = $this->authService->generateToken('testuser');
        $decoded = $this->authService->validateToken($token);

        expect($decoded)->not->toBeFalse();
        expect($decoded->sub)->toBe('testuser');
    });

    test('invalid token returns false', function () {
        $result = $this->authService->validateToken('invalid.token.here');
        expect($result)->toBeFalse();
    });

    test('authentication with correct credentials succeeds', function () {
        $username = $this->config['auth']['username'] ?? 'admin';
        $password = $this->config['auth']['password'] ?? 'admin';

        $token = $this->authService->authenticate($username, $password);

        expect($token)->not->toBeFalse();
        expect($token)->toBeString();
    });

    test('authentication with wrong credentials fails', function () {
        $result = $this->authService->authenticate('wronguser', 'wrongpass');
        expect($result)->toBeFalse();
    });

});
