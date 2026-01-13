<?php

namespace Ade\BugBell\Controllers;

use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class UIController
{
    protected $config;

    public function __construct()
    {
        $this->config = config('bugbell');
    }

    /**
     * Show login page
     */
    public function showLogin()
    {
        // If UI is disabled, return 404
        if (! $this->config['ui']['enabled']) {
            abort(404, 'UI not enabled');
        }

        // If auth is disabled, redirect to dashboard
        if (! $this->config['ui']['auth_enabled']) {
            return Redirect::route('bugbell.dashboard');
        }

        return View::make('slack-notifier::login');
    }

    /**
     * Show dashboard
     */
    public function showDashboard()
    {
        // If UI is disabled, return 404
        if (! $this->config['ui']['enabled']) {
            abort(404, 'UI not enabled');
        }

        // Authentication is handled by JavaScript
        return View::make('slack-notifier::dashboard', [
            'config' => $this->config,
        ]);
    }

    /**
     * Show the dedicated errors page
     */
    public function showErrorsPage()
    {
        return View::make('slack-notifier::errors');
    }

    /**
     * Show analytics page
     */
    // public function showAnalyticsPage()
    // {
    //     return View::make('slack-notifier::analytics', [
    //         'config' => $this->config
    //     ]);
    // }

    /**
     * Show settings page
     */
    public function showSettingsPage()
    {
        return View::make('slack-notifier::settings', [
            'config' => $this->config,
        ]);
    }

    /**
     * Show profile page
     */
    public function showProfilePage()
    {
        return View::make('slack-notifier::profile', [
            'config' => $this->config,
        ]);
    }

    /**
     * Show system logs page
     */
    public function showSystemLogsPage()
    {
        return View::make('slack-notifier::system-logs');
    }

    /**
     * Handle logout
     */
    public function logout()
    {
        Session::forget([
            'error_monitor_jwt_token',
            'error_monitor_user',
        ]);

        return Redirect::route('bugbell.login')->with('message', 'Logged out successfully.');
    }
}
