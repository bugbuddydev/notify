<?php

namespace Ade\BugBell\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class AuthService
{
    protected $config;

    protected $secretKey;

    public function __construct()
    {
        $this->config = config('bugbell');
        $this->secretKey = $this->getSecretKey();
    }

    /**
     * Credentials are read from environment/config only (never from the settings DB).
     */
    public function authenticate($username, $password)
    {
        if (! $this->isAuthConfigured()) {
            return false;
        }

        if ($this->requiresJwtSecret() && ! $this->hasExplicitJwtSecret()) {
            Log::error('BugBell: Set BUGBELL_JWT_SECRET in production before using the dashboard.');

            return false;
        }

        $expectedUsername = (string) ($this->config['auth']['username'] ?? '');
        $expectedPassword = (string) ($this->config['auth']['password'] ?? '');

        if (hash_equals($expectedUsername, (string) $username)
            && hash_equals($expectedPassword, (string) $password)) {
            return $this->generateToken($username);
        }

        return false;
    }

    /**
     * Whether dashboard/API login can be used (non-empty env credentials).
     */
    public function isAuthConfigured(): bool
    {
        $username = trim((string) ($this->config['auth']['username'] ?? ''));
        $password = (string) ($this->config['auth']['password'] ?? '');

        return $username !== '' && $password !== '';
    }

    public function requiresJwtSecret(): bool
    {
        if (! ($this->config['auth']['require_jwt_secret_in_production'] ?? true)) {
            return false;
        }

        return app()->environment('production');
    }

    public function hasExplicitJwtSecret(): bool
    {
        $configSecret = $this->config['auth']['jwt_secret'] ?? null;

        if (! empty($configSecret)) {
            return true;
        }

        $envSecret = env('BUGBELL_JWT_SECRET') ?? env('SLACK_NOTIFIER_JWT_SECRET');

        return ! empty($envSecret);
    }

    /**
     * Get JWT secret — must be set explicitly in production.
     */
    protected function getSecretKey(): string
    {
        $configSecret = $this->config['auth']['jwt_secret'] ?? null;
        if (! empty($configSecret)) {
            return $configSecret;
        }

        $envSecret = env('BUGBELL_JWT_SECRET') ?? env('SLACK_NOTIFIER_JWT_SECRET');
        if (! empty($envSecret)) {
            return $envSecret;
        }

        if ($this->requiresJwtSecret()) {
            throw new RuntimeException(
                'BUGBELL_JWT_SECRET must be set in production. Generate one with: php artisan key:generate --show'
            );
        }

        if (app()->environment('local', 'testing')) {
            return 'bugbell-local-dev-secret-do-not-use-in-production';
        }

        throw new RuntimeException(
            'BUGBELL_JWT_SECRET is not configured. Set it in your .env file.'
        );
    }

    /**
     * Generate JWT token
     */
    public function generateToken($username)
    {
        $payload = [
            'iss' => 'slack-notifier',
            'aud' => 'slack-notifier-ui',
            'iat' => time(),
            'exp' => time() + ($this->config['auth']['session_timeout'] ?? 120) * 60,
            'sub' => $username,
            'jti' => Str::random(32),
        ];

        return JWT::encode($payload, $this->secretKey, 'HS256');
    }

    /**
     * Validate JWT token
     */
    public function validateToken($token)
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secretKey, 'HS256'));

            if ($decoded->exp < time()) {
                return false;
            }

            return $decoded;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Refresh token
     */
    public function refreshToken($token)
    {
        $decoded = $this->validateToken($token);

        if (! $decoded) {
            return false;
        }

        return $this->generateToken($decoded->sub);
    }

    /**
     * Get token from request (multiple sources)
     */
    public function getTokenFromRequest($request)
    {
        $authHeader = $request->header('Authorization');
        if ($authHeader && strpos($authHeader, 'Bearer ') === 0) {
            return substr($authHeader, 7);
        }

        $tokenHeader = $request->header('X-Auth-Token');
        if ($tokenHeader) {
            return $tokenHeader;
        }

        $cookieToken = $request->cookie('bugbell_token');
        if ($cookieToken) {
            return $cookieToken;
        }

        $sessionToken = session('bugbell_token');
        if ($sessionToken) {
            return $sessionToken;
        }

        return null;
    }
}
