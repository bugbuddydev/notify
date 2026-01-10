<?php

namespace Ade\BugBell\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationService
{
    protected $config;

    public function __construct()
    {
        $this->config = Config::get('bugbell');
    }

    /**
     * Send notification to all enabled receivers
     */
    public function notify(Throwable $exception, array $context = [])
    {
        if (! ($this->config['notifications']['enabled'] ?? true)) {
            return;
        }

        $receivers = $this->getEnabledReceivers();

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
     * Get enabled receivers from configuration
     */
    protected function getEnabledReceivers()
    {
        $receivers = $this->config['notifications']['receivers'] ?? 'slack';

        if (is_string($receivers)) {
            return array_map('trim', explode(',', $receivers));
        }

        return is_array($receivers) ? $receivers : ['slack'];
    }

    /**
     * Send notification to Slack
     */
    public function notifySlack(Throwable $exception, array $context = [])
    {
        if (! ($this->config['slack']['enabled'] ?? true)) {
            return;
        }

        $webhookUrl = $this->config['slack']['webhook_url'] ?? null;
        if (! $webhookUrl) {
            return;
        }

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
            'username' => $this->config['slack']['username'] ?? 'Error Notifier',
            'icon_emoji' => $this->config['slack']['icon_emoji'] ?? ':warning:',
        ];

        if (isset($this->config['slack']['channel'])) {
            $payload['channel'] = $this->config['slack']['channel'];
        }

        $response = Http::post($webhookUrl, $payload);

        if (! $response->successful()) {
            Log::error('Slack notification failed: '.$response->body());
        }
    }

    /**
     * Send notification via Email
     */
    public function notifyMail(Throwable $exception, array $context = [])
    {
        if (! ($this->config['mail']['enabled'] ?? false)) {
            return;
        }

        $to = $this->config['mail']['to'] ?? null;
        if (! $to) {
            return;
        }

        $request = request();
        $subject = ($this->config['mail']['subject_prefix'] ?? '[Error Alert]').' '.$exception->getMessage();

        $data = [
            'exception' => $exception,
            'request' => $request,
            'context' => $context,
            'url' => $request ? $request->url() : 'N/A',
        ];

        try {
            Mail::send('slack-notifier::emails.error', $data, function ($message) use ($to, $subject) {
                $message->to($to)
                    ->subject($subject)
                    ->from($this->config['mail']['from'] ?? config('mail.from.address'));
            });
        } catch (\Exception $e) {
            Log::error('Mail notification failed: '.$e->getMessage());
        }
    }

    /**
     * Send notification to Discord
     */
    public function notifyDiscord(Throwable $exception, array $context = [])
    {
        if (! ($this->config['discord']['enabled'] ?? false)) {
            return;
        }

        $webhookUrl = $this->config['discord']['webhook_url'] ?? null;
        if (! $webhookUrl) {
            return;
        }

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

        if (isset($this->config['discord']['username'])) {
            $payload['username'] = $this->config['discord']['username'];
        }

        if (isset($this->config['discord']['avatar_url'])) {
            $payload['avatar_url'] = $this->config['discord']['avatar_url'];
        }

        $response = Http::post($webhookUrl, $payload);

        if (! $response->successful()) {
            Log::error('Discord notification failed: '.$response->body());
        }
    }

    /**
     * Send notification to Microsoft Teams
     */
    public function notifyTeams(Throwable $exception, array $context = [])
    {
        if (! ($this->config['teams']['enabled'] ?? false)) {
            return;
        }

        $webhookUrl = $this->config['teams']['webhook_url'] ?? null;
        if (! $webhookUrl) {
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
            Log::error('Teams notification failed: '.$response->body());
        }
    }

    /**
     * Send notification to Telegram
     */
    public function notifyTelegram(Throwable $exception, array $context = [])
    {
        if (! ($this->config['telegram']['enabled'] ?? false)) {
            return;
        }

        $botToken = $this->config['telegram']['bot_token'] ?? null;
        $chatId = $this->config['telegram']['chat_id'] ?? null;

        if (! $botToken || ! $chatId) {
            return;
        }

        $request = request();
        $parseMode = $this->config['telegram']['parse_mode'] ?? 'HTML';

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
            'disable_notification' => $this->config['telegram']['disable_notification'] ?? false,
        ];

        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
        $response = Http::post($url, $payload);

        if (! $response->successful()) {
            Log::error('Telegram notification failed: '.$response->body());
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
