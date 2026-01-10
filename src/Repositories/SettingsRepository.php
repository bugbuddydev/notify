<?php

namespace Ade\BugBell\Repositories;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SettingsRepository
{
    protected $connection;

    protected $table = 'slack_notifier_settings';

    protected $cache = [];

    public function __construct()
    {
        $this->connection = config('bugbell.database.connection', 'ade_bugbell_sqlite');
    }

    /**
     * Get a setting value by key
     */
    public function get(string $key, $default = null)
    {
        // Check cache first
        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }

        try {
            $setting = DB::connection($this->connection)
                ->table($this->table)
                ->where('key', $key)
                ->first();

            if (! $setting) {
                return $default;
            }

            $value = $this->castValue($setting->value, $setting->type);
            $this->cache[$key] = $value;

            return $value;
        } catch (\Exception $e) {
            Log::warning("SettingsRepository: Failed to get setting '{$key}': ".$e->getMessage());

            return $default;
        }
    }

    /**
     * Get all settings for a group
     */
    public function getGroup(string $group): array
    {
        try {
            $settings = DB::connection($this->connection)
                ->table($this->table)
                ->where('group', $group)
                ->get();

            $result = [];
            foreach ($settings as $setting) {
                // Remove group prefix from key for easier access
                $key = str_replace($group.'.', '', $setting->key);
                $result[$key] = $this->castValue($setting->value, $setting->type);
            }

            return $result;
        } catch (\Exception $e) {
            Log::warning("SettingsRepository: Failed to get group '{$group}': ".$e->getMessage());

            return [];
        }
    }

    /**
     * Get all settings as nested array (similar to config structure)
     */
    public function all(): array
    {
        try {
            $settings = DB::connection($this->connection)
                ->table($this->table)
                ->get();

            $result = [];
            foreach ($settings as $setting) {
                $parts = explode('.', $setting->key);
                $value = $this->castValue($setting->value, $setting->type);

                // Build nested array
                $current = &$result;
                foreach ($parts as $i => $part) {
                    if ($i === count($parts) - 1) {
                        $current[$part] = $value;
                    } else {
                        if (! isset($current[$part])) {
                            $current[$part] = [];
                        }
                        $current = &$current[$part];
                    }
                }
            }

            return $result;
        } catch (\Exception $e) {
            Log::warning('SettingsRepository: Failed to get all settings: '.$e->getMessage());

            return [];
        }
    }

    /**
     * Check if a notification channel is enabled
     */
    public function isChannelEnabled(string $channel): bool
    {
        return (bool) $this->get("{$channel}.enabled", false);
    }

    /**
     * Get webhook URL for a channel
     */
    public function getWebhookUrl(string $channel): ?string
    {
        return $this->get("{$channel}.webhook_url");
    }

    /**
     * Get all channel settings
     */
    public function getChannelSettings(string $channel): array
    {
        return $this->getGroup($channel);
    }

    /**
     * Check if notifications are globally enabled
     */
    public function isNotificationsEnabled(): bool
    {
        return (bool) $this->get('notifications.enabled', true);
    }

    /**
     * Get enabled notification receivers
     */
    public function getEnabledReceivers(): array
    {
        $receiversString = $this->get('notifications.receivers', 'slack');

        if (is_string($receiversString)) {
            return array_filter(array_map('trim', explode(',', $receiversString)));
        }

        return is_array($receiversString) ? $receiversString : ['slack'];
    }

    /**
     * Get cooldown minutes
     */
    public function getCooldownMinutes(): int
    {
        return (int) $this->get('notifications.cooldown_minutes', 30);
    }

    /**
     * Cast value based on type
     */
    protected function castValue($value, $type)
    {
        return match ($type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $value,
            'json' => json_decode($value, true) ?? [],
            default => $value,
        };
    }

    /**
     * Clear the internal cache
     */
    public function clearCache(): void
    {
        $this->cache = [];
    }
}
