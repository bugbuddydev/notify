<?php

namespace Ade\BugBell\Controllers;

use Ade\BugBell\Http\Requests\Auth\LoginRequest;
use Ade\BugBell\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AuthApiController
{
    protected $authService;

    protected $config;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
        $this->config = config('bugbell');
    }

    /**
     * Login endpoint
     */
    /**
     * Login endpoint
     */
    public function login(LoginRequest $request): JsonResponse
    {

        $username = $request->input('username');
        $password = $request->input('password');
        $ip = $request->ip();

        // Rate limiting key
        $throttleKey = 'login_attempts:'.$ip;
        $maxAttempts = $this->config['auth']['max_attempts'] ?? 5;
        $decayMinutes = $this->config['auth']['decay_minutes'] ?? 1;

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'success' => false,
                'message' => 'Too many login attempts. Please try again in '.$seconds.' seconds.',
            ], 429);
        }

        $token = $this->authService->authenticate($username, $password);

        if (! $token) {
            RateLimiter::hit($throttleKey, $decayMinutes * 60);

            $message = 'Invalid credentials';
            if ($this->authService->requiresJwtSecret() && ! $this->authService->hasExplicitJwtSecret()) {
                $message = 'Authentication is not configured. Set BUGBELL_JWT_SECRET in your .env file.';
            } elseif (! $this->authService->isAuthConfigured()) {
                $message = 'Authentication is not configured. Set BUGBELL_AUTH_USERNAME and BUGBELL_AUTH_PASSWORD in .env.';
            }

            return response()->json([
                'success' => false,
                'message' => $message,
            ], 401);
        }

        RateLimiter::clear($throttleKey);

        // Store token in session for web requests
        session(['bugbell_token' => $token]);

        $sessionTimeout = $this->config['auth']['session_timeout'] ?? 120;

        // Return response with token in cookie
        return response()->json([
            'success' => true,
            'message' => 'Authentication successful',
            'token' => $token,
            'expires_in' => $sessionTimeout * 60,
        ])->cookie('bugbell_token', $token, $sessionTimeout);
    }

    /**
     * Validate token endpoint
     */
    public function validate(Request $request): JsonResponse
    {
        $token = $this->authService->getTokenFromRequest($request);

        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'Token not provided',
            ], 401);
        }

        $decoded = $this->authService->validateToken($token);

        if (! $decoded) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired token',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'Token is valid',
            'user' => $decoded->sub,
            'expires_at' => $decoded->exp,
        ]);
    }

    /**
     * Refresh token endpoint
     */
    public function refresh(Request $request): JsonResponse
    {
        $token = $this->authService->getTokenFromRequest($request);

        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'Token not provided',
            ], 401);
        }

        $newToken = $this->authService->refreshToken($token);

        if (! $newToken) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired token',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'Token refreshed successfully',
            'token' => $newToken,
            'expires_in' => ($this->config['auth']['session_timeout'] ?? 120) * 60,
        ]);
    }

    /**
     * Logout endpoint (clear session and cookie)
     */
    public function logout(): JsonResponse
    {
        // Clear session token
        session()->forget('bugbell_token');

        // Return response that clears the cookie
        return response()->json([
            'success' => true,
            'message' => 'Logout successful',
        ])->cookie('bugbell_token', '', -1); // Expire the cookie
    }
}
