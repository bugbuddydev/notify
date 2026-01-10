<?php

namespace Ade\BugBell\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Str;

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
     * Get a stable JWT secret key
     */
    protected function getSecretKey(): string
    {
        // 1. Check config first
        $configSecret = $this->config['auth']['jwt_secret'] ?? null;
        if ($configSecret && !empty($configSecret)) {
            return $configSecret;
        }

        // 2. Check environment variable
        $envSecret = env('BUGBELL_JWT_SECRET') ?? env('SLACK_NOTIFIER_JWT_SECRET');
        if ($envSecret && !empty($envSecret)) {
            return $envSecret;
        }

        // 3. Generate and cache a stable secret (persists across requests)
        $cacheKey = 'bugbell_jwt_secret';
        
        return \Illuminate\Support\Facades\Cache::rememberForever($cacheKey, function () {
            return \Illuminate\Support\Str::random(64);
        });
    }

    /**
     * Authenticate user with username and password
     */
    public function authenticate($username, $password)
    {
        $expectedUsername = $this->config['auth']['username'];
        $expectedPassword = $this->config['auth']['password'];

        if ($username === $expectedUsername && $password === $expectedPassword) {
            return $this->generateToken($username);
        }

        return false;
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

            // Check if token is expired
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
        // 1. Check Authorization header (Bearer token)
        $authHeader = $request->header('Authorization');
        if ($authHeader && strpos($authHeader, 'Bearer ') === 0) {
            return substr($authHeader, 7);
        }

        // 2. Check X-Auth-Token header
        $tokenHeader = $request->header('X-Auth-Token');
        if ($tokenHeader) {
            return $tokenHeader;
        }

        // 3. Check cookie
        $cookieToken = $request->cookie('bugbell_token');
        if ($cookieToken) {
            return $cookieToken;
        }

        // 4. Check session
        $sessionToken = session('bugbell_token');
        if ($sessionToken) {
            return $sessionToken;
        }

        // 5. Check query parameter (last resort)
        $tokenParam = $request->query('token');
        if ($tokenParam) {
            return $tokenParam;
        }

        return null;
    }
}
