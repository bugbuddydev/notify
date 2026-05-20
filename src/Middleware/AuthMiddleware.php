<?php

namespace Ade\BugBell\Middleware;

use Ade\BugBell\Services\AuthService;
use Closure;
use Illuminate\Http\Request;

class AuthMiddleware
{
    public function __construct(protected AuthService $authService) {}

    /**
     * Server-side protection for BugBell dashboard pages (JWT in cookie or session).
     */
    public function handle(Request $request, Closure $next)
    {
        $config = config('bugbell');

        if (! ($config['ui']['auth_enabled'] ?? true)) {
            return $next($request);
        }

        $token = $this->authService->getTokenFromRequest($request);
        $decoded = $token ? $this->authService->validateToken($token) : false;

        if (! $decoded) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            return redirect()->route('bugbell.login')
                ->with('error', 'Authentication required');
        }

        $request->merge(['auth_user' => $decoded->sub ?? null]);

        return $next($request);
    }
}
