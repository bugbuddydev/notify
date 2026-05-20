<?php

namespace Ade\BugBell;

use Ade\BugBell\Console\SetupSlackNotifierCommand;
use Ade\BugBell\Controllers\AuthApiController;
use Ade\BugBell\Controllers\ErrorLogController;
use Ade\BugBell\Controllers\SettingsController;
use Ade\BugBell\Controllers\SystemLogController;
use Ade\BugBell\Controllers\UIController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class SlackNotificationServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Register configuration
        $this->mergeConfigFrom(
            __DIR__.'/helpers/config/bugbell.php', 'bugbell'
        );

        // Bind repository interface to implementation based on storage type
        // Note: When using SQLite, the package creates an isolated connection
        // (ade_bugbell_sqlite) that is independent from the project's database
        $this->app->bind(
            \Ade\BugBell\Repositories\Contracts\ErrorLogRepositoryInterface::class,
            function ($app) {
                $config = config('bugbell');
                $storage = $config['error_logging']['storage'] ?? 'sqlite';

                if ($storage === 'redis') {
                    return $app->make(\Ade\BugBell\Repositories\RedisErrorLogRepository::class);
                }

                // SQLite repository uses isolated connection (ade_bugbell_sqlite)
                // This is completely separate from the project's main database
                return $app->make(\Ade\BugBell\Repositories\SqliteErrorLogRepository::class);
            }
        );

        // Register SettingsRepository as singleton (reads from SQLite database)
        $this->app->singleton(
            \Ade\BugBell\Repositories\SettingsRepository::class,
            function ($app) {
                return new \Ade\BugBell\Repositories\SettingsRepository;
            }
        );
    }

    public function boot()
    {
        // 1. Ensure isolated SQLite connection is configured
        $this->configureIsolatedConnection();

        // 2. Load settings from DB into config
        $this->loadSettingsFromDatabase();

        $config = config('bugbell');

        // Register middleware
        $this->app['router']->aliasMiddleware('slack-notifier.auth', \Ade\BugBell\Middleware\AuthMiddleware::class);
        $this->app['router']->aliasMiddleware('slack-notifier.ui', \Ade\BugBell\Middleware\AuthMiddleware::class);
        $this->app['router']->aliasMiddleware('slack-notifier.jwt', \Ade\BugBell\Middleware\JwtAuthMiddleware::class);

        // Publish configuration
        $this->publishes([
            __DIR__.'/helpers/config/bugbell.php' => config_path('bugbell.php'),
        ], 'slack-notifier-config');

        // Publish views
        $this->publishes([
            __DIR__.'/views' => resource_path('views/vendor/slack-notifier'),
        ], 'slack-notifier-views');

        // Publish assets (JavaScript, CSS, images)
        $this->publishes([
            __DIR__.'/public' => public_path('vendor/bugbell'),
        ], 'slack-notifier-assets');

        // Publish all resources
        $this->publishes([
            __DIR__.'/helpers/config/bugbell.php' => config_path('bugbell.php'),
            __DIR__.'/views' => resource_path('views/vendor/slack-notifier'),
            __DIR__.'/public' => public_path('vendor/bugbell'),
        ], 'slack-notifier');

        // Register commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                SetupSlackNotifierCommand::class,
            ]);
        }

        // Register API routes
        $this->registerApiRoutes();

        // Register UI routes if enabled
        if ($config && isset($config['ui']['enabled']) && $config['ui']['enabled']) {
            $this->registerUiRoutes();
            $this->loadViewsFrom(__DIR__.'/views', 'slack-notifier');
        }
    }

    protected function registerApiRoutes()
    {
        $config = config('bugbell');

        if (! $config || ! isset($config['api']['enabled']) || ! $config['api']['enabled']) {
            return;
        }

        $apiPrefix = $config['api']['prefix'] ?? 'api/error-logs';

        $apiRateLimit = $config['api']['rate_limit'] ?? 100;

        // API Routes for error logging
        Route::group(['prefix' => $apiPrefix, 'middleware' => ['api', 'throttle:'.$apiRateLimit.',1']], function () {
            // Authentication routes (no protection needed)
            Route::post('/auth/login', [AuthApiController::class, 'login'])->name('bugbell.api.login');
            Route::post('/auth/validate', [AuthApiController::class, 'validate'])->name('bugbell.api.validate');
            Route::post('/auth/refresh', [AuthApiController::class, 'refresh'])->name('bugbell.api.refresh');
            Route::post('/auth/logout', [AuthApiController::class, 'logout'])->name('bugbell.api.logout');

            // Protected API routes (require JWT authentication)
            Route::group(['middleware' => 'slack-notifier.jwt'], function () {
                // Log errors
                Route::post('/log', [ErrorLogController::class, 'logError'])->name('bugbell.api.log');

                // Get errors
                Route::get('/recent', [ErrorLogController::class, 'getRecentErrors'])->name('bugbell.api.recent');
                Route::get('/paginated', [ErrorLogController::class, 'getPaginatedErrors'])->name('bugbell.api.paginated');
                Route::get('/error/{id}', [ErrorLogController::class, 'getErrorById'])->name('bugbell.api.error');

                // Search errors
                Route::get('/search', [ErrorLogController::class, 'searchErrors'])->name('bugbell.api.search');

                // Statistics and analytics
                Route::get('/stats', [ErrorLogController::class, 'getStats'])->name('bugbell.api.stats');
                Route::get('/stats/hourly', [ErrorLogController::class, 'getHourlyStats'])->name('bugbell.api.stats.hourly');
                Route::get('/stats/top-errors', [ErrorLogController::class, 'getTopErrors'])->name('bugbell.api.stats.top-errors');
                Route::get('/analytics', [ErrorLogController::class, 'getAnalytics'])->name('bugbell.api.analytics');

                // System management
                Route::post('/clear-logs', [ErrorLogController::class, 'clearOldLogs'])->name('bugbell.api.clear-logs');
                Route::delete('/clear-all-logs', [ErrorLogController::class, 'clearAllLogs'])->name('bugbell.api.clear-all');
                Route::get('/system-info', [ErrorLogController::class, 'getSystemInfo'])->name('bugbell.api.system-info');

                // Export functionality
                Route::get('/export/analytics', [ErrorLogController::class, 'exportAnalytics'])->name('bugbell.api.export.analytics');
                Route::get('/export/all', [ErrorLogController::class, 'exportAllData'])->name('bugbell.api.export.all');

                // Settings
                Route::get('/settings', [SettingsController::class, 'getSettings'])->name('bugbell.api.settings.get');
                Route::post('/settings', [SettingsController::class, 'updateSettings'])->name('bugbell.api.settings.update');
                Route::post('/settings/test-notification', [SettingsController::class, 'testNotification'])->name('bugbell.api.settings.test');

                // System Logs
                Route::get('/system-logs/files', [SystemLogController::class, 'getLogFiles'])->name('bugbell.api.logs.files');
                Route::get('/system-logs/{filename}', [SystemLogController::class, 'getLogContent'])->name('bugbell.api.logs.content');
                Route::get('/system-logs/{filename}/download', [SystemLogController::class, 'downloadLog'])->name('bugbell.api.logs.download');
            });
        });
    }

    protected function registerUiRoutes()
    {
        $config = config('bugbell');
        $prefix = $config['ui']['route_prefix'] ?? 'bugbell';

        // UI Routes (web session + server-side JWT auth on protected pages)
        Route::group(['prefix' => $prefix, 'middleware' => ['web']], function () {
            Route::get('/login', [UIController::class, 'showLogin'])->name('bugbell.login');

            Route::middleware('slack-notifier.ui')->group(function () {
                Route::get('/', [UIController::class, 'showDashboard'])->name('bugbell.dashboard');
                Route::get('/dashboard', [UIController::class, 'showDashboard']);
                Route::get('/errors', [UIController::class, 'showErrorsPage'])->name('bugbell.errors');
                Route::get('/settings', [UIController::class, 'showSettingsPage'])->name('bugbell.settings');
                Route::get('/profile', [UIController::class, 'showProfilePage'])->name('bugbell.profile');
                Route::get('/system-logs', [UIController::class, 'showSystemLogsPage'])->name('bugbell.system-logs');
                Route::post('/logout', [UIController::class, 'logout'])->name('bugbell.logout');
            });
        });
    }

    protected function configureIsolatedConnection()
    {
        $connectionName = 'ade_bugbell_sqlite';

        // Only configure if not already set (or if we need to ensure it's correct)
        // We force it here to be sure it's available for the package
        $config = config('bugbell');
        $databasePath = $config['database']['path'] ?? storage_path('logs/slack_error_logs.sqlite');

        // Ensure the directory exists
        $directory = dirname($databasePath);
        if (! file_exists($directory)) {
            @mkdir($directory, 0755, true);
        }

        // Ensure the file exists
        if (! file_exists($databasePath)) {
            @touch($databasePath);
        }

        config(["database.connections.{$connectionName}" => [
            'driver' => 'sqlite',
            'database' => $databasePath,
            'foreign_key_constraints' => true,
        ]]);
    }

    protected function loadSettingsFromDatabase()
    {
        try {
            // Check if settings table exists
            $pdo = \Illuminate\Support\Facades\DB::connection('ade_bugbell_sqlite')->getPdo();
            $result = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='slack_notifier_settings'");

            if (! $result || ! $result->fetch()) {
                return; // Table not created yet (e.g. before migrations run)
            }

            // Fetch all settings
            $settings = \Illuminate\Support\Facades\DB::connection('ade_bugbell_sqlite')
                ->table('slack_notifier_settings')
                ->get();

            foreach ($settings as $setting) {
                // Auth credentials must come from .env only
                if (str_starts_with($setting->key, 'auth.')) {
                    continue;
                }

                // Determine value based on type
                $value = $setting->value;
                if ($setting->type === 'boolean') {
                    $value = (bool) $value;
                } elseif ($setting->type === 'integer') {
                    $value = (int) $value;
                } elseif ($setting->type === 'json') {
                    $value = json_decode($value, true);
                }

                // Merge into config (e.g. key='slack.webhook_url' => config('bugbell.slack.webhook_url'))
                config(["bugbell.{$setting->key}" => $value]);
            }
        } catch (\Exception $e) {
            // Silently fail if DB connection issues (will rely on defaults/env)
        }
    }
}
