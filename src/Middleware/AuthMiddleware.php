<?php

namespace Ade\BugBell\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AuthMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $config = config('bugbell');

        // If auth is disabled, allow access
        if (! $config['ui']['auth_enabled']) {
            return $next($request);
        }

        // Check if user is authenticated
        if (! session('error_monitor_authenticated')) {
            return redirect()->route('bugbell.login');
        }

        // Validate auth token
        if (! session('error_monitor_auth_token')) {
            session()->forget('error_monitor_authenticated');

            return redirect()->route('bugbell.login');
        }

        // Check session expiration
        $expiresAt = session('error_monitor_expires_at');
        if ($expiresAt && Carbon::parse($expiresAt)->isPast()) {
            session()->forget([
                'error_monitor_authenticated',
                'error_monitor_auth_token',
                'error_monitor_login_time',
                'error_monitor_expires_at',
            ]);

            return redirect()->route('bugbell.login');
        }

        // Extend session if needed
        if ($expiresAt) {
            $newExpiresAt = now()->addMinutes($config['auth']['session_timeout'] ?? 120);
            session(['error_monitor_expires_at' => $newExpiresAt]);
        }

        return $next($request);
    }
}
