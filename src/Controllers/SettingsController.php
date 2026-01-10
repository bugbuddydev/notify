<?php

namespace Ade\BugBell\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;

class SettingsController
{
    protected $connection = 'ade_bugbell_sqlite';

    protected $table = 'slack_notifier_settings';

    /**
     * Get current settings from SQLite database
     */
    public function getSettings(): JsonResponse
    {
        try {
            // Read all settings from SQLite database
            $settings = $this->loadSettingsFromDatabase();

            return Response::json([
                'success' => true,
                'data' => [
                    'notifications' => [
                        'enabled' => $settings['notifications.enabled'] ?? true,
                        'receivers' => $this->parseReceivers($settings['notifications.receivers'] ?? 'slack'),
                        'cooldown_minutes' => (int) ($settings['notifications.cooldown_minutes'] ?? 30),
                    ],
                    'slack' => [
                        'enabled' => $settings['slack.enabled'] ?? true,
                        'webhook_url' => $settings['slack.webhook_url'] ?? '',
                        'channel' => $settings['slack.channel'] ?? '#general',
                        'username' => $settings['slack.username'] ?? 'BugBell',
                        'icon_emoji' => $settings['slack.icon_emoji'] ?? ':warning:',
                    ],
                    'mail' => [
                        'enabled' => $settings['mail.enabled'] ?? false,
                        'to' => $settings['mail.to'] ?? '',
                        'from' => $settings['mail.from'] ?? '',
                        'subject_prefix' => $settings['mail.subject_prefix'] ?? '[BugBell Alert]',
                    ],
                    'discord' => [
                        'enabled' => $settings['discord.enabled'] ?? false,
                        'webhook_url' => $settings['discord.webhook_url'] ?? '',
                        'username' => $settings['discord.username'] ?? 'BugBell',
                        'avatar_url' => $settings['discord.avatar_url'] ?? '',
                    ],
                    'teams' => [
                        'enabled' => $settings['teams.enabled'] ?? false,
                        'webhook_url' => $settings['teams.webhook_url'] ?? '',
                    ],
                    'telegram' => [
                        'enabled' => $settings['telegram.enabled'] ?? false,
                        'bot_token' => $settings['telegram.bot_token'] ?? '',
                        'chat_id' => $settings['telegram.chat_id'] ?? '',
                        'parse_mode' => $settings['telegram.parse_mode'] ?? 'HTML',
                        'disable_notification' => $settings['telegram.disable_notification'] ?? false,
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            // Fallback to config if database fails
            return $this->getSettingsFromConfig();
        }
    }

    /**
     * Load all settings from SQLite database as key-value array
     */
    protected function loadSettingsFromDatabase(): array
    {
        $settings = [];

        $rows = DB::connection($this->connection)
            ->table($this->table)
            ->get();

        foreach ($rows as $row) {
            $value = $row->value;

            // Convert based on type
            if ($row->type === 'boolean') {
                $value = (bool) $value;
            } elseif ($row->type === 'integer') {
                $value = (int) $value;
            } elseif ($row->type === 'json') {
                $value = json_decode($value, true);
            }

            $settings[$row->key] = $value;
        }

        return $settings;
    }

    /**
     * Fallback: Get settings from config file
     */
    protected function getSettingsFromConfig(): JsonResponse
    {
        $config = config('bugbell');

        return Response::json([
            'success' => true,
            'data' => [
                'notifications' => [
                    'enabled' => $config['notifications']['enabled'] ?? true,
                    'receivers' => $this->parseReceivers($config['notifications']['receivers'] ?? 'slack'),
                    'cooldown_minutes' => $config['notifications']['cooldown_minutes'] ?? 30,
                ],
                'slack' => [
                    'enabled' => $config['slack']['enabled'] ?? true,
                    'webhook_url' => $config['slack']['webhook_url'] ?? '',
                    'channel' => $config['slack']['channel'] ?? '#general',
                    'username' => $config['slack']['username'] ?? 'BugBell',
                    'icon_emoji' => $config['slack']['icon_emoji'] ?? ':warning:',
                ],
                'mail' => [
                    'enabled' => $config['mail']['enabled'] ?? false,
                    'to' => $config['mail']['to'] ?? '',
                    'from' => $config['mail']['from'] ?? '',
                    'subject_prefix' => $config['mail']['subject_prefix'] ?? '[BugBell Alert]',
                ],
                'discord' => [
                    'enabled' => $config['discord']['enabled'] ?? false,
                    'webhook_url' => $config['discord']['webhook_url'] ?? '',
                    'username' => $config['discord']['username'] ?? 'BugBell',
                    'avatar_url' => $config['discord']['avatar_url'] ?? '',
                ],
                'teams' => [
                    'enabled' => $config['teams']['enabled'] ?? false,
                    'webhook_url' => $config['teams']['webhook_url'] ?? '',
                ],
                'telegram' => [
                    'enabled' => $config['telegram']['enabled'] ?? false,
                    'bot_token' => $config['telegram']['bot_token'] ?? '',
                    'chat_id' => $config['telegram']['chat_id'] ?? '',
                    'parse_mode' => $config['telegram']['parse_mode'] ?? 'HTML',
                    'disable_notification' => $config['telegram']['disable_notification'] ?? false,
                ],
            ],
            'source' => 'config_fallback',
        ]);
    }

    /**
     * Update settings - stores in SQLite database
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'notifications.enabled' => 'boolean',
            'notifications.receivers' => 'array',
            'notifications.receivers.*' => 'in:mail,slack,discord,teams,telegram,none',
            'notifications.cooldown_minutes' => 'integer|min:0|max:1440',
            'slack.enabled' => 'boolean',
            'slack.webhook_url' => 'nullable|url',
            'slack.channel' => 'nullable|string',
            'slack.username' => 'nullable|string',
            'slack.icon_emoji' => 'nullable|string',
            'mail.enabled' => 'boolean',
            'mail.to' => 'nullable|email',
            'mail.from' => 'nullable|email',
            'mail.subject_prefix' => 'nullable|string',
            'discord.enabled' => 'boolean',
            'discord.webhook_url' => 'nullable|url',
            'discord.username' => 'nullable|string',
            'discord.avatar_url' => 'nullable|url',
            'teams.enabled' => 'boolean',
            'teams.webhook_url' => 'nullable|url',
            'telegram.enabled' => 'boolean',
            'telegram.bot_token' => 'nullable|string',
            'telegram.chat_id' => 'nullable|string',
            'telegram.parse_mode' => 'nullable|in:HTML,Markdown',
            'telegram.disable_notification' => 'boolean',
        ]);

        if ($validator->fails()) {
            return Response::json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            // Define settings mapping with their types
            $settingsMap = [
                'notifications' => [
                    'enabled' => 'boolean',
                    'receivers' => 'string', // Will be imploded from array
                    'cooldown_minutes' => 'integer',
                ],
                'slack' => [
                    'enabled' => 'boolean',
                    'webhook_url' => 'string',
                    'channel' => 'string',
                    'username' => 'string',
                    'icon_emoji' => 'string',
                ],
                'mail' => [
                    'enabled' => 'boolean',
                    'to' => 'string',
                    'from' => 'string',
                    'subject_prefix' => 'string',
                ],
                'discord' => [
                    'enabled' => 'boolean',
                    'webhook_url' => 'string',
                    'username' => 'string',
                    'avatar_url' => 'string',
                ],
                'teams' => [
                    'enabled' => 'boolean',
                    'webhook_url' => 'string',
                ],
                'telegram' => [
                    'enabled' => 'boolean',
                    'bot_token' => 'string',
                    'chat_id' => 'string',
                    'parse_mode' => 'string',
                    'disable_notification' => 'boolean',
                ],
            ];

            // Process each group from request
            foreach ($settingsMap as $group => $fields) {
                if ($request->has($group)) {
                    $data = $request->input($group);

                    foreach ($fields as $field => $type) {
                        if (isset($data[$field])) {
                            $value = $data[$field];

                            // Handle receivers array -> string conversion
                            if ($group === 'notifications' && $field === 'receivers' && is_array($value)) {
                                $value = implode(',', array_filter($value));
                            }

                            // Convert boolean to string for storage
                            if ($type === 'boolean') {
                                $value = $value ? '1' : '0';
                            }

                            // Store in database
                            $this->saveSetting("{$group}.{$field}", (string) $value, $type, $group);

                            // Update config in memory for current request
                            Config::set("bugbell.{$group}.{$field}", $data[$field]);
                        }
                    }
                }
            }

            return Response::json([
                'success' => true,
                'message' => 'Settings saved to database successfully',
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to update settings: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Save a single setting to the database
     */
    protected function saveSetting(string $key, string $value, string $type, string $group): void
    {
        $existing = DB::connection($this->connection)
            ->table($this->table)
            ->where('key', $key)
            ->first();

        $data = [
            'key' => $key,
            'value' => $value,
            'type' => $type,
            'group' => $group,
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::connection($this->connection)
                ->table($this->table)
                ->where('key', $key)
                ->update($data);
        } else {
            $data['created_at'] = now();
            DB::connection($this->connection)
                ->table($this->table)
                ->insert($data);
        }
    }

    /**
     * Test notification for a specific receiver
     */
    public function testNotification(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'receiver' => 'required|in:slack,mail,discord,teams,telegram',
        ]);

        if ($validator->fails()) {
            return Response::json([
                'success' => false,
                'message' => 'Invalid receiver',
            ], 422);
        }

        $receiver = $request->input('receiver');

        try {
            // Load settings from database and update config for this request
            $this->refreshConfigFromDatabase();

            // Create a test exception
            $testException = new \Exception('This is a test error notification from BugBell');

            $notificationService = new \Ade\BugBell\Services\NotificationService;

            // Temporarily enable the receiver for testing
            Config::set("bugbell.{$receiver}.enabled", true);

            switch ($receiver) {
                case 'slack':
                    $notificationService->notifySlack($testException);
                    break;
                case 'mail':
                    $notificationService->notifyMail($testException);
                    break;
                case 'discord':
                    $notificationService->notifyDiscord($testException);
                    break;
                case 'teams':
                    $notificationService->notifyTeams($testException);
                    break;
                case 'telegram':
                    $notificationService->notifyTelegram($testException);
                    break;
            }

            return Response::json([
                'success' => true,
                'message' => "Test notification sent to {$receiver}",
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to send test notification: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Refresh Laravel config from database settings
     */
    protected function refreshConfigFromDatabase(): void
    {
        $settings = $this->loadSettingsFromDatabase();

        foreach ($settings as $key => $value) {
            Config::set("bugbell.{$key}", $value);
        }
    }

    /**
     * Parse receivers string/array into array
     */
    protected function parseReceivers($receivers)
    {
        if (is_string($receivers)) {
            return array_map('trim', explode(',', $receivers));
        }

        return is_array($receivers) ? $receivers : ['slack'];
    }
}
