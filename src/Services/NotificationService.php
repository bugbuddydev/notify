<?php

namespace Ade\BugBell\Services;

use Ade\BugBell\Repositories\SettingsRepository;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class NotificationService
{
    protected $settings;

    public function __construct(?SettingsRepository $settings = null)
    {
        $this->settings = $settings ?? app(SettingsRepository::class);
    }

    /**
     * Send notification to all enabled receivers
     */
    public function notify(Throwable $exception, array $context = [])
    {
        if (! $this->settings->isNotificationsEnabled()) {
            return;
        }

        $receivers = $this->settings->getEnabledReceivers();

        if (empty($receivers) || in_array('none', $receivers)) {
            return;
        }

        foreach ($receivers as $receiver) {
            try {
                switch (strtolower($receiver)) {
                    case 'slack':
                        $this->notifySlack($exception, $context);
                        break;
                    case 'mail':
                    case 'email':
                        $this->notifyMail($exception, $context);
                        break;
                    case 'discord':
                        $this->notifyDiscord($exception, $context);
                        break;
                    case 'teams':
                        $this->notifyTeams($exception, $context);
                        break;
                    case 'telegram':
                        $this->notifyTelegram($exception, $context);
                        break;
                }
            } catch (\Exception $e) {
                Log::error("Failed to send notification via {$receiver}: ".$e->getMessage());
            }
        }
    }

    /**
     * Send a test notification for a channel (validates config and surfaces delivery errors).
     *
     * @throws RuntimeException
     */
    public function sendTestNotification(string $receiver, Throwable $exception): void
    {
        match ($receiver) {
            'slack' => $this->notifySlack($exception, strict: true),
            'mail' => $this->notifyMail($exception, strict: true),
            'discord' => $this->notifyDiscord($exception, strict: true),
            'teams' => $this->notifyTeams($exception, strict: true),
            'telegram' => $this->notifyTelegram($exception, strict: true),
            default => throw new RuntimeException("Unknown notification receiver: {$receiver}"),
        };
    }

    /**
     * Send notification to Slack
     */
    public function notifySlack(Throwable $exception, array $context = [], bool $strict = false): void
    {
        if (! $strict && ! $this->settings->isChannelEnabled('slack')) {
            return;
        }

        $webhookUrl = trim((string) $this->settings->getWebhookUrl('slack'));
        if ($webhookUrl === '') {
            if ($strict) {
                throw new RuntimeException('Slack webhook URL is not configured. Save your settings before testing.');
            }

            return;
        }

        $slackSettings = $this->settings->getChannelSettings('slack');
        $request = request();

        $sections = [
            [
                'label' => ':warning: Error Encountered :boom:',
                'value' => '',
            ],
            [
                'label' => 'Request URI',
                'value' => $request ? $request->getRequestUri() : 'N/A',
            ],
            [
                'label' => 'Method',
                'value' => $request ? $request->getMethod() : 'N/A',
            ],
            [
                'label' => 'Error Code',
                'value' => $exception->getCode(),
            ],
            [
                'label' => 'Error',
                'value' => $exception->getMessage(),
            ],
            [
                'label' => 'ErrorFile',
                'value' => $exception->getFile(),
            ],
            [
                'label' => 'ErrorLine',
                'value' => $exception->getLine(),
            ],
        ];

        $blocks = [];
        foreach ($sections as $section) {
            $blocks[] = [
                'type' => 'section',
                'text' => [
                    'type' => 'mrkdwn',
                    'text' => "*{$section['label']} : *\n```".($section['value'] ?? '').'```',
                ],
            ];
        }

        $payload = [
            'text' => $request ? $request->url() : 'Error Notification',
            'blocks' => $blocks,
            'username' => $slackSettings['username'] ?? 'BugBell',
            'icon_emoji' => $slackSettings['icon_emoji'] ?? ':warning:',
        ];

        if (! empty($slackSettings['channel'])) {
            $payload['channel'] = $slackSettings['channel'];
        }

        $response = Http::post($webhookUrl, $payload);

        if (! $response->successful()) {
            $message = 'Slack notification failed: '.$response->body();
            if ($strict) {
                throw new RuntimeException($message);
            }
            Log::error($message);
        }
    }

    /**
     * Send notification via Email
     */
    public function notifyMail(Throwable $exception, array $context = [], bool $strict = false): void
    {
        if (! $strict && ! $this->settings->isChannelEnabled('mail')) {
            return;
        }

        $mailSettings = $this->settings->getChannelSettings('mail');
        $to = trim((string) ($mailSettings['to'] ?? ''));

        if ($to === '') {
            if ($strict) {
                throw new RuntimeException('Mail recipient (to) is not configured. Save your settings before testing.');
            }

            return;
        }

        $request = request();
        $subjectPrefix = $mailSettings['subject_prefix'] ?? '[BugBell Alert]';
        $subject = $subjectPrefix.' '.$exception->getMessage();

        $data = [
            'exception' => $exception,
            'request' => $request,
            'context' => $context,
            'url' => $request ? $request->url() : 'N/A',
        ];

        try {
            Mail::send('slack-notifier::emails.error', $data, function ($message) use ($to, $subject, $mailSettings) {
                $message->to($to)
                    ->subject($subject)
                    ->from($mailSettings['from'] ?? config('mail.from.address'));
            });
        } catch (\Exception $e) {
            if ($strict) {
                throw new RuntimeException('Mail notification failed: '.$e->getMessage(), 0, $e);
            }
            Log::error('Mail notification failed: '.$e->getMessage());
        }
    }

    /**
     * Send notification to Discord
     */
    public function notifyDiscord(Throwable $exception, array $context = [], bool $strict = false): void
    {
        if (! $strict && ! $this->settings->isChannelEnabled('discord')) {
            return;
        }

        $webhookUrl = trim((string) $this->settings->getWebhookUrl('discord'));
        if ($webhookUrl === '') {
            if ($strict) {
                throw new RuntimeException('Discord webhook URL is not configured. Save your settings before testing.');
            }

            return;
        }

        $discordSettings = $this->settings->getChannelSettings('discord');
        $request = request();

        $embed = [
            'title' => 'Error Encountered',
            'description' => $exception->getMessage(),
            'color' => 15158332, // Red color
            'fields' => [
                [
                    'name' => 'Error Code',
                    'value' => (string) $exception->getCode(),
                    'inline' => true,
                ],
                [
                    'name' => 'File',
                    'value' => $exception->getFile(),
                    'inline' => false,
                ],
                [
                    'name' => 'Line',
                    'value' => (string) $exception->getLine(),
                    'inline' => true,
                ],
                [
                    'name' => 'Request URI',
                    'value' => $request ? $request->getRequestUri() : 'N/A',
                    'inline' => false,
                ],
                [
                    'name' => 'Method',
                    'value' => $request ? $request->getMethod() : 'N/A',
                    'inline' => true,
                ],
            ],
            'timestamp' => now()->toISOString(),
        ];

        $payload = [
            'embeds' => [$embed],
        ];

        if (! empty($discordSettings['username'])) {
            $payload['username'] = $discordSettings['username'];
        }

        if (! empty($discordSettings['avatar_url'])) {
            $payload['avatar_url'] = $discordSettings['avatar_url'];
        }

        $response = Http::post($webhookUrl, $payload);

        if (! $response->successful()) {
            $message = 'Discord notification failed: '.$response->body();
            if ($strict) {
                throw new RuntimeException($message);
            }
            Log::error($message);
        }
    }

    /**
     * Send notification to Microsoft Teams
     */
    public function notifyTeams(Throwable $exception, array $context = [], bool $strict = false): void
    {
        if (! $strict && ! $this->settings->isChannelEnabled('teams')) {
            return;
        }

        $webhookUrl = trim((string) $this->settings->getWebhookUrl('teams'));
        if ($webhookUrl === '') {
            if ($strict) {
                throw new RuntimeException('Microsoft Teams webhook URL is not configured. Save your settings before testing.');
            }

            return;
        }

        $request = request();
        $facts = [
            [
                'name' => 'Error Code',
                'value' => (string) $exception->getCode(),
            ],
            [
                'name' => 'File',
                'value' => $exception->getFile(),
            ],
            [
                'name' => 'Line',
                'value' => (string) $exception->getLine(),
            ],
            [
                'name' => 'Request URI',
                'value' => $request ? $request->getRequestUri() : 'N/A',
            ],
            [
                'name' => 'Method',
                'value' => $request ? $request->getMethod() : 'N/A',
            ],
        ];

        $payload = [
            '@type' => 'MessageCard',
            '@context' => 'https://schema.org/extensions',
            'summary' => 'Error Alert',
            'themeColor' => 'FF0000',
            'title' => 'Error Encountered',
            'sections' => [
                [
                    'activityTitle' => $exception->getMessage(),
                    'facts' => $facts,
                    'markdown' => true,
                ],
            ],
        ];

        $response = Http::post($webhookUrl, $payload);

        if (! $response->successful()) {
            $message = 'Teams notification failed: '.$response->body();
            if ($strict) {
                throw new RuntimeException($message);
            }
            Log::error($message);
        }
    }

    /**
     * Send notification to Telegram
     */
    public function notifyTelegram(Throwable $exception, array $context = [], bool $strict = false): void
    {
        if (! $strict && ! $this->settings->isChannelEnabled('telegram')) {
            return;
        }

        $telegramSettings = $this->settings->getChannelSettings('telegram');
        $botToken = trim((string) ($telegramSettings['bot_token'] ?? ''));
        $chatId = trim((string) ($telegramSettings['chat_id'] ?? ''));

        if ($botToken === '' || $chatId === '') {
            if ($strict) {
                throw new RuntimeException('Telegram bot token and chat ID are required. Save your settings before testing.');
            }

            return;
        }

        $request = request();
        $parseMode = $telegramSettings['parse_mode'] ?? 'HTML';

        // Format message based on parse mode
        if ($parseMode === 'HTML') {
            $message = $this->formatTelegramHtml($exception, $request);
        } else {
            $message = $this->formatTelegramMarkdown($exception, $request);
        }

        $payload = [
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => $parseMode,
            'disable_notification' => $telegramSettings['disable_notification'] ?? false,
        ];

        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
        $response = Http::post($url, $payload);

        if (! $response->successful()) {
            $message = 'Telegram notification failed: '.$response->body();
            if ($strict) {
                throw new RuntimeException($message);
            }
            Log::error($message);
        }
    }

    /**
     * Format Telegram message with HTML
     */
    protected function formatTelegramHtml(Throwable $exception, $request): string
    {
        $appName = config('app.name', 'Application');
        $url = $request ? $request->url() : 'N/A';

        return "🚨 <b>Error Alert - {$appName}</b>\n\n"
            ."<b>Message:</b>\n<code>".htmlspecialchars($exception->getMessage())."</code>\n\n"
            .'<b>File:</b> <code>'.$exception->getFile()."</code>\n"
            .'<b>Line:</b> '.$exception->getLine()."\n"
            .'<b>Code:</b> '.$exception->getCode()."\n\n"
            ."<b>Request:</b>\n"
            .'• URI: '.($request ? $request->getRequestUri() : 'N/A')."\n"
            .'• Method: '.($request ? $request->getMethod() : 'N/A')."\n"
            .'• URL: '.$url."\n\n"
            .'⏰ '.now()->toDateTimeString();
    }

    /**
     * Format Telegram message with Markdown
     */
    protected function formatTelegramMarkdown(Throwable $exception, $request): string
    {
        $appName = config('app.name', 'Application');

        return "🚨 *Error Alert - {$appName}*\n\n"
            ."*Message:*\n`".$exception->getMessage()."`\n\n"
            .'*File:* `'.$exception->getFile()."`\n"
            .'*Line:* '.$exception->getLine()."\n"
            .'*Code:* '.$exception->getCode()."\n\n"
            ."*Request:*\n"
            .'• URI: '.($request ? $request->getRequestUri() : 'N/A')."\n"
            .'• Method: '.($request ? $request->getMethod() : 'N/A')."\n\n"
            .'⏰ '.now()->toDateTimeString();
    }
}
