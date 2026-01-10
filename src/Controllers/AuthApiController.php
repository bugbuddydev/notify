<?php

namespace Ade\BugBell\Controllers;

use Ade\BugBell\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $username = $request->input('username');
        $password = $request->input('password');
        $ip = $request->ip();

        // Rate limiting key
        $throttleKey = 'login_attempts:'.$ip;
        $maxAttempts = $this->config['auth']['max_attempts'] ?? 5;
        $decayMinutes = $this->config['auth']['decay_minutes'] ?? 1;

        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = \Illuminate\Support\Facades\RateLimiter::availableIn($throttleKey);

            return response()->json([
                'success' => false,
                'message' => 'Too many login attempts. Please try again in '.$seconds.' seconds.',
            ], 429);
        }

        $token = $this->authService->authenticate($username, $password);

        if (! $token) {
            \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, $decayMinutes * 60);

            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }

        \Illuminate\Support\Facades\RateLimiter::clear($throttleKey);

        return response()->json([
            'success' => true,
            'message' => 'Authentication successful',
            'token' => $token,
            'expires_in' => ($this->config['auth']['session_timeout'] ?? 120) * 60,
        ]);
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
     * Logout endpoint (client-side token invalidation)
     */
    public function logout(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Logout successful. Please discard your token.',
        ]);
    }
}
