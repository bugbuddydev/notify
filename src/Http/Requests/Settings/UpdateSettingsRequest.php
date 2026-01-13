<?php

namespace Ade\BugBell\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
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
        ];
    }
}
