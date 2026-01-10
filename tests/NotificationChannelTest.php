<?php

use Ade\BugBell\Services\NotificationService;

beforeEach(function () {
    $this->config = config('bugbell') ?? [];
});

describe('Notification Channels', function () {

    test('NotificationService can be instantiated', function () {
        $service = new NotificationService;
        expect($service)->toBeInstanceOf(NotificationService::class);
    });

    test('Slack configuration exists', function () {
        expect($this->config)->toHaveKey('slack');
        expect($this->config['slack'])->toHaveKey('enabled');
        expect($this->config['slack'])->toHaveKey('webhook_url');
    });

    test('Discord configuration exists', function () {
        expect($this->config)->toHaveKey('discord');
        expect($this->config['discord'])->toHaveKey('enabled');
        expect($this->config['discord'])->toHaveKey('webhook_url');
    });

    test('Telegram configuration exists', function () {
        expect($this->config)->toHaveKey('telegram');
        expect($this->config['telegram'])->toHaveKey('enabled');
        expect($this->config['telegram'])->toHaveKey('bot_token');
        expect($this->config['telegram'])->toHaveKey('chat_id');
        expect($this->config['telegram'])->toHaveKey('parse_mode');
    });

    test('Mail configuration exists', function () {
        expect($this->config)->toHaveKey('mail');
        expect($this->config['mail'])->toHaveKey('enabled');
        expect($this->config['mail'])->toHaveKey('to');
    });

    test('Teams configuration exists', function () {
        expect($this->config)->toHaveKey('teams');
        expect($this->config['teams'])->toHaveKey('enabled');
        expect($this->config['teams'])->toHaveKey('webhook_url');
    });

    test('Notifications configuration exists', function () {
        expect($this->config)->toHaveKey('notifications');
        expect($this->config['notifications'])->toHaveKey('enabled');
        expect($this->config['notifications'])->toHaveKey('receivers');
        expect($this->config['notifications'])->toHaveKey('cooldown_minutes');
    });

    test('Telegram parse mode is valid', function () {
        $parseMode = $this->config['telegram']['parse_mode'] ?? 'HTML';
        expect($parseMode)->toBeIn(['HTML', 'Markdown']);
    });

    test('NotificationService has all channel methods', function () {
        $service = new NotificationService;

        expect(method_exists($service, 'notifySlack'))->toBeTrue();
        expect(method_exists($service, 'notifyDiscord'))->toBeTrue();
        expect(method_exists($service, 'notifyTelegram'))->toBeTrue();
        expect(method_exists($service, 'notifyMail'))->toBeTrue();
        expect(method_exists($service, 'notifyTeams'))->toBeTrue();
    });

});

describe('Webhook URL Validation', function () {

    test('Slack webhook URL format is valid', function () {
        $webhookUrl = $this->config['slack']['webhook_url'] ?? '';

        if (empty($webhookUrl)) {
            $this->markTestSkipped('Slack webhook URL not configured');
        }

        expect($webhookUrl)->toStartWith('https://hooks.slack.com/');
    });

    test('Discord webhook URL format is valid', function () {
        $webhookUrl = $this->config['discord']['webhook_url'] ?? '';

        if (empty($webhookUrl)) {
            $this->markTestSkipped('Discord webhook URL not configured');
        }

        expect($webhookUrl)->toStartWith('https://discord.com/api/webhooks/');
    });

});
