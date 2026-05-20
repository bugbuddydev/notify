<?php

namespace Ade\BugBell\Jobs;

use Ade\BugBell\Repositories\SettingsRepository;
use Ade\BugBell\Services\NotificationService;
use Ade\BugBell\Support\SerializedThrowable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendErrorNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 30;

    public function __construct(public SerializedThrowable $exception)
    {
        $connection = config('bugbell.notifications.queue_connection');
        $queue = config('bugbell.notifications.queue_name');

        if ($connection) {
            $this->onConnection($connection);
        }

        if ($queue) {
            $this->onQueue($queue);
        }
    }

    public function handle(): void
    {
        $settings = app(SettingsRepository::class);
        $notificationService = new NotificationService($settings);
        $notificationService->notify($this->exception->toThrowable());
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('BugBell notification job failed: '.$exception->getMessage());
    }
}
