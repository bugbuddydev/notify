<?php

namespace Ade\BugBell;

use Ade\BugBell\Repositories\SettingsRepository;
use Ade\BugBell\Services\NotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SlackNotifier
{
    /**
     * Notify about an error using configured notification channels
     */
    public static function ErrorNotify(Throwable $exception)
    {
        try {
            // Log the error to storage
            $errorLogService = app(\Ade\BugBell\Services\ErrorLogService::class);
            $errorLogService->logError($exception);

            // Check notification cooldown
            if (! self::shouldSendNotification($exception)) {
                return;
            }

            // Send notifications via configured channels (reads from SQLite)
            $settings = app(SettingsRepository::class);
            $notificationService = new NotificationService($settings);
            $notificationService->notify($exception);

            // Mark notification as sent
            self::markNotificationSent($exception);
        } catch (Throwable $innerException) {
            // Log the inner exception if needed
            Log::error('Error sending notification: '.$innerException->getMessage());
        }
    }

    /**
     * Check if notification should be sent based on cooldown
     */
    protected static function shouldSendNotification(Throwable $exception)
    {
        $settings = app(SettingsRepository::class);

        // If notifications are disabled, don't send
        if (! $settings->isNotificationsEnabled()) {
            return false;
        }

        // If cooldown is disabled (0 minutes), always send
        $cooldownMinutes = $settings->getCooldownMinutes();
        if ($cooldownMinutes <= 0) {
            return true;
        }

        // Create a unique key for this error type
        $errorKey = self::getErrorKey($exception);
        $cacheKey = 'bugbell_cooldown:'.$errorKey;

        // Check if we've sent a notification for this error recently
        return ! Cache::has($cacheKey);
    }

    /**
     * Mark notification as sent to prevent duplicates during cooldown
     */
    protected static function markNotificationSent(Throwable $exception)
    {
        $settings = app(SettingsRepository::class);
        $cooldownMinutes = $settings->getCooldownMinutes();

        if ($cooldownMinutes > 0) {
            $errorKey = self::getErrorKey($exception);
            $cacheKey = 'bugbell_cooldown:'.$errorKey;

            // Cache the notification for the cooldown period
            Cache::put($cacheKey, true, Carbon::now()->addMinutes($cooldownMinutes));
        }
    }

    /**
     * Generate a unique key for an error to track cooldown
     */
    protected static function getErrorKey(Throwable $exception)
    {
        // Create a key based on error message and file to group similar errors
        $message = $exception->getMessage();
        $file = $exception->getFile();
        $line = $exception->getLine();

        return md5($message.'|'.$file.'|'.$line);
    }

    /**
     * Send a custom Slack notification (legacy method)
     */
    public function notify($message, $webhookUrl = null)
    {
        try {
            // Try to get webhook URL from database first, fallback to config
            $url = $webhookUrl;

            if (empty($url)) {
                $settings = app(SettingsRepository::class);
                $url = $settings->getWebhookUrl('slack');
            }

            if (empty($url)) {
                $url = Config::get('bugbell.slack.webhook_url');
            }

            if (empty($url)) {
                Log::info('Slack webhook URL not configured');

                return;
            }

            $response = Http::post($url, $message);

            // Optionally, check the response if you need to handle errors
            if (! $response->successful()) {
                // You can log an error or handle it as per your need
                Log::error('Slack notification failed: '.$response->body());
            }
        } catch (Throwable $innerException) {
            // Log the inner exception if needed
            Log::error('Error sending Slack notification: '.$innerException->getMessage());
        }
    }
}
