<?php

namespace Ade\BugBell\Middleware;

use Ade\BugBell\Services\AuthService;
use Closure;
use Illuminate\Http\Request;

class JwtAuthMiddleware
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function handle(Request $request, Closure $next)
    {
        $config = config('bugbell');

        // If auth is disabled, allow access
        if (! $config['ui']['auth_enabled']) {
            return $next($request);
        }

        // Get token from request
        $token = $this->authService->getTokenFromRequest($request);

        if (! $token) {
            return $this->unauthorizedResponse();
        }

        // Validate token
        $decoded = $this->authService->validateToken($token);

        if (! $decoded) {
            return $this->unauthorizedResponse();
        }

        // Add user info to request
        $request->merge(['auth_user' => $decoded->sub]);

        return $next($request);
    }

    protected function unauthorizedResponse()
    {
        if (request()->expectsJson()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return redirect()->route('bugbell.login')->with('error', 'Authentication required');
    }
}
