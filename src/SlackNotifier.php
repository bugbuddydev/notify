<?php

namespace Ade\BugBell;

use Ade\BugBell\Jobs\SendErrorNotificationJob;
use Ade\BugBell\Repositories\SettingsRepository;
use Ade\BugBell\Services\NotificationService;
use Ade\BugBell\Support\ExceptionReporter;
use Ade\BugBell\Support\SerializedThrowable;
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
    public static function ErrorNotify(Throwable $exception): void
    {
        try {
            if (! ExceptionReporter::shouldReport($exception)) {
                return;
            }

            $errorLogService = app(\Ade\BugBell\Services\ErrorLogService::class);
            $errorLogService->logError($exception);

            if (! self::shouldSendNotification($exception)) {
                return;
            }

            self::dispatchNotification($exception);
            self::markNotificationSent($exception);
        } catch (Throwable $innerException) {
            Log::error('Error sending notification: '.$innerException->getMessage());
        }
    }

    /**
     * Dispatch notification to queue or send synchronously.
     */
    protected static function dispatchNotification(Throwable $exception): void
    {
        $useQueue = (bool) config('bugbell.notifications.queue', true);

        if ($useQueue && class_exists(SendErrorNotificationJob::class)) {
            try {
                SendErrorNotificationJob::dispatch(SerializedThrowable::fromThrowable($exception));

                return;
            } catch (Throwable $e) {
                Log::warning('BugBell queue dispatch failed, sending synchronously: '.$e->getMessage());
            }
        }

        self::sendNotificationSync($exception);
    }

    protected static function sendNotificationSync(Throwable $exception): void
    {
        $settings = app(SettingsRepository::class);
        $notificationService = new NotificationService($settings);
        $notificationService->notify($exception);
    }

    /**
     * Check if notification should be sent based on cooldown
     */
    protected static function shouldSendNotification(Throwable $exception): bool
    {
        if (! ExceptionReporter::isPackageEnabled()) {
            return false;
        }

        $settings = app(SettingsRepository::class);

        if (! $settings->isNotificationsEnabled()) {
            return false;
        }

        $cooldownMinutes = $settings->getCooldownMinutes();
        if ($cooldownMinutes <= 0) {
            return true;
        }

        $errorKey = self::getErrorKey($exception);
        $cacheKey = 'bugbell_cooldown:'.$errorKey;

        return ! Cache::has($cacheKey);
    }

    /**
     * Mark notification as sent to prevent duplicates during cooldown
     */
    protected static function markNotificationSent(Throwable $exception): void
    {
        $settings = app(SettingsRepository::class);
        $cooldownMinutes = $settings->getCooldownMinutes();

        if ($cooldownMinutes > 0) {
            $errorKey = self::getErrorKey($exception);
            $cacheKey = 'bugbell_cooldown:'.$errorKey;

            Cache::put($cacheKey, true, Carbon::now()->addMinutes($cooldownMinutes));
        }
    }

    /**
     * Generate a unique key for an error to track cooldown
     */
    protected static function getErrorKey(Throwable $exception): string
    {
        $message = $exception->getMessage();
        $file = $exception->getFile();
        $line = $exception->getLine();

        return md5($message.'|'.$file.'|'.$line);
    }

    /**
     * Send a custom Slack notification (legacy method)
     */
    public function notify($message, $webhookUrl = null): void
    {
        if (! ExceptionReporter::isPackageEnabled()) {
            return;
        }

        try {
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

            if (! $response->successful()) {
                Log::error('Slack notification failed: '.$response->body());
            }
        } catch (Throwable $innerException) {
            Log::error('Error sending Slack notification: '.$innerException->getMessage());
        }
    }
}
