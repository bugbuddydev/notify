@extends('slack-notifier::layouts.app')

@section('content')
<!-- Settings Header -->
<div class="mb-8">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-stone-900 dark:text-slate-100">Settings</h1>
            <p class="text-stone-600 dark:text-slate-400 mt-1">
                Configure your error notification preferences
            </p>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="resetSettings()" class="inline-flex items-center px-4 py-2 border border-stone-300 dark:border-slate-600 text-stone-700 dark:text-slate-300 text-sm font-medium rounded-lg hover:bg-stone-50 dark:hover:bg-slate-700 transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                Reset
            </button>
            <button onclick="saveSettings()" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                Save Changes
            </button>
        </div>
    </div>
</div>

<!-- Settings Sections -->
<div class="space-y-6">
    <!-- Notification Receivers -->
    <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700">
        <div class="px-6 py-4 border-b border-stone-200 dark:border-slate-700">
            <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100">Notification Receivers</h3>
            <p class="text-sm text-stone-600 dark:text-slate-400 mt-1">Select where to send error notifications</p>
        </div>
        <div class="p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <label class="text-sm font-medium text-stone-700 dark:text-slate-300">Enable Notifications</label>
                    <p class="text-xs text-stone-500 dark:text-slate-400">Master switch for all notifications</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" id="notificationsEnabled" class="sr-only peer" checked>
                    <div class="w-11 h-6 bg-stone-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:peer-focus:ring-indigo-800 rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-stone-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                </label>
            </div>

            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-3">Select Receivers</label>
                <div class="space-y-3">
                    <label class="flex items-center space-x-3 cursor-pointer">
                        <input type="checkbox" id="receiverSlack" value="slack" class="w-4 h-4 text-indigo-600 border-stone-300 rounded focus:ring-indigo-500">
                        <div class="flex-1">
                            <span class="text-sm font-medium text-stone-700 dark:text-slate-300">Slack</span>
                            <p class="text-xs text-stone-500 dark:text-slate-400">Send notifications to Slack channel</p>
                        </div>
                    </label>
                    <label class="flex items-center space-x-3 cursor-pointer">
                        <input type="checkbox" id="receiverMail" value="mail" class="w-4 h-4 text-indigo-600 border-stone-300 rounded focus:ring-indigo-500">
                        <div class="flex-1">
                            <span class="text-sm font-medium text-stone-700 dark:text-slate-300">Email</span>
                            <p class="text-xs text-stone-500 dark:text-slate-400">Send notifications via email</p>
                        </div>
                    </label>
                    <label class="flex items-center space-x-3 cursor-pointer">
                        <input type="checkbox" id="receiverDiscord" value="discord" class="w-4 h-4 text-indigo-600 border-stone-300 rounded focus:ring-indigo-500">
                        <div class="flex-1">
                            <span class="text-sm font-medium text-stone-700 dark:text-slate-300">Discord</span>
                            <p class="text-xs text-stone-500 dark:text-slate-400">Send notifications to Discord webhook</p>
                        </div>
                    </label>
                    <label class="flex items-center space-x-3 cursor-pointer">
                        <input type="checkbox" id="receiverTeams" value="teams" class="w-4 h-4 text-indigo-600 border-stone-300 rounded focus:ring-indigo-500">
                        <div class="flex-1">
                            <span class="text-sm font-medium text-stone-700 dark:text-slate-300">Microsoft Teams</span>
                            <p class="text-xs text-stone-500 dark:text-slate-400">Send notifications to Teams channel</p>
                        </div>
                    </label>
                    <label class="flex items-center space-x-3 cursor-pointer">
                        <input type="checkbox" id="receiverNone" value="none" class="w-4 h-4 text-indigo-600 border-stone-300 rounded focus:ring-indigo-500">
                        <div class="flex-1">
                            <span class="text-sm font-medium text-stone-700 dark:text-slate-300">None</span>
                            <p class="text-xs text-stone-500 dark:text-slate-400">Disable all notifications (only log errors)</p>
                        </div>
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Delay Time (Cooldown)</label>
                <div class="flex items-center space-x-3">
                    <input type="number" id="cooldownMinutes" value="30" min="0" max="1440" class="w-32 border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
                    <span class="text-sm text-stone-600 dark:text-slate-400">minutes</span>
                </div>
                <p class="text-xs text-stone-500 dark:text-slate-400 mt-1">Delay before sending another notification for the same error (0 = no delay)</p>
            </div>
        </div>
    </div>

    <!-- Slack Configuration -->
    <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700" id="slackConfig">
        <div class="px-6 py-4 border-b border-stone-200 dark:border-slate-700">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100">Slack Configuration</h3>
                    <p class="text-sm text-stone-600 dark:text-slate-400 mt-1">Configure Slack webhook settings</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" id="slackEnabled" class="sr-only peer">
                    <div class="w-11 h-6 bg-stone-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:peer-focus:ring-indigo-800 rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-stone-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                </label>
            </div>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Webhook URL</label>
                <input type="url" id="slackWebhookUrl" placeholder="https://hooks.slack.com/services/..." class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
                <p class="text-xs text-stone-500 dark:text-slate-400 mt-1">Your Slack webhook URL</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Channel</label>
                <input type="text" id="slackChannel" placeholder="#errors" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Username</label>
                <input type="text" id="slackUsername" placeholder="Error Notifier" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Icon Emoji</label>
                <input type="text" id="slackIconEmoji" placeholder=":warning:" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
            </div>
            <button onclick="testNotification('slack')" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors">
                Test Notification
            </button>
        </div>
    </div>

    <!-- Email Configuration -->
    <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700" id="mailConfig">
        <div class="px-6 py-4 border-b border-stone-200 dark:border-slate-700">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100">Email Configuration</h3>
                    <p class="text-sm text-stone-600 dark:text-slate-400 mt-1">Configure email notification settings</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" id="mailEnabled" class="sr-only peer">
                    <div class="w-11 h-6 bg-stone-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:peer-focus:ring-indigo-800 rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-stone-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                </label>
            </div>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Recipient Email</label>
                <input type="email" id="mailTo" placeholder="admin@example.com" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">From Email</label>
                <input type="email" id="mailFrom" placeholder="noreply@example.com" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Subject Prefix</label>
                <input type="text" id="mailSubjectPrefix" placeholder="[Error Alert]" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
            </div>
            <button onclick="testNotification('mail')" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors">
                Test Notification
            </button>
        </div>
    </div>

    <!-- Discord Configuration -->
    <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700" id="discordConfig">
        <div class="px-6 py-4 border-b border-stone-200 dark:border-slate-700">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100">Discord Configuration</h3>
                    <p class="text-sm text-stone-600 dark:text-slate-400 mt-1">Configure Discord webhook settings</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" id="discordEnabled" class="sr-only peer">
                    <div class="w-11 h-6 bg-stone-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:peer-focus:ring-indigo-800 rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-stone-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                </label>
            </div>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Webhook URL</label>
                <input type="url" id="discordWebhookUrl" placeholder="https://discord.com/api/webhooks/..." class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Username</label>
                <input type="text" id="discordUsername" placeholder="Error Notifier" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Avatar URL (Optional)</label>
                <input type="url" id="discordAvatarUrl" placeholder="https://example.com/avatar.png" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
            </div>
            <button onclick="testNotification('discord')" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors">
                Test Notification
            </button>
        </div>
    </div>

    <!-- Teams Configuration -->
    <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700" id="teamsConfig">
        <div class="px-6 py-4 border-b border-stone-200 dark:border-slate-700">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100">Microsoft Teams Configuration</h3>
                    <p class="text-sm text-stone-600 dark:text-slate-400 mt-1">Configure Teams webhook settings</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" id="teamsEnabled" class="sr-only peer">
                    <div class="w-11 h-6 bg-stone-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:peer-focus:ring-indigo-800 rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-stone-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                </label>
            </div>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Webhook URL</label>
                <input type="url" id="teamsWebhookUrl" placeholder="https://outlook.office.com/webhook/..." class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
            </div>
            <button onclick="testNotification('teams')" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors">
                Test Notification
            </button>
        </div>
    </div>
</div>

<script>
const API_BASE = '/api/error-logs';
let token = localStorage.getItem('error_monitor_token');

document.addEventListener('DOMContentLoaded', function() {
    loadSettings();
    setupReceiverToggle();
});

function setupReceiverToggle() {
    const receivers = ['receiverSlack', 'receiverMail', 'receiverDiscord', 'receiverTeams', 'receiverNone'];
    receivers.forEach(id => {
        document.getElementById(id).addEventListener('change', function() {
            if (this.id === 'receiverNone' && this.checked) {
                // Uncheck all others
                receivers.filter(r => r !== 'receiverNone').forEach(r => {
                    document.getElementById(r).checked = false;
                });
            } else if (this.checked) {
                // Uncheck "none"
                document.getElementById('receiverNone').checked = false;
            }
            toggleConfigSections();
        });
    });
}

function toggleConfigSections() {
    const slackChecked = document.getElementById('receiverSlack').checked;
    const mailChecked = document.getElementById('receiverMail').checked;
    const discordChecked = document.getElementById('receiverDiscord').checked;
    const teamsChecked = document.getElementById('receiverTeams').checked;

    document.getElementById('slackConfig').style.display = slackChecked ? 'block' : 'none';
    document.getElementById('mailConfig').style.display = mailChecked ? 'block' : 'none';
    document.getElementById('discordConfig').style.display = discordChecked ? 'block' : 'none';
    document.getElementById('teamsConfig').style.display = teamsChecked ? 'block' : 'none';
}

async function loadSettings() {
    try {
        const response = await fetch(`${API_BASE}/settings`, {
            headers: {
                'Authorization': `Bearer ${token}`,
                'Content-Type': 'application/json'
            }
        });

        if (!response.ok) {
            throw new Error('Failed to load settings');
        }

        const result = await response.json();
        if (result.success) {
            populateSettings(result.data);
        }
    } catch (error) {
        console.error('Error loading settings:', error);
        showNotification('Failed to load settings', 'error');
    }
}

function populateSettings(data) {
    // Notifications
    document.getElementById('notificationsEnabled').checked = data.notifications.enabled;
    document.getElementById('cooldownMinutes').value = data.notifications.cooldown_minutes || 30;

    // Receivers
    const receivers = data.notifications.receivers || [];
    document.getElementById('receiverSlack').checked = receivers.includes('slack');
    document.getElementById('receiverMail').checked = receivers.includes('mail');
    document.getElementById('receiverDiscord').checked = receivers.includes('discord');
    document.getElementById('receiverTeams').checked = receivers.includes('teams');
    document.getElementById('receiverNone').checked = receivers.includes('none');

    // Slack
    document.getElementById('slackEnabled').checked = data.slack.enabled;
    document.getElementById('slackWebhookUrl').value = data.slack.webhook_url || '';
    document.getElementById('slackChannel').value = data.slack.channel || '';
    document.getElementById('slackUsername').value = data.slack.username || '';
    document.getElementById('slackIconEmoji').value = data.slack.icon_emoji || '';

    // Mail
    document.getElementById('mailEnabled').checked = data.mail.enabled;
    document.getElementById('mailTo').value = data.mail.to || '';
    document.getElementById('mailFrom').value = data.mail.from || '';
    document.getElementById('mailSubjectPrefix').value = data.mail.subject_prefix || '';

    // Discord
    document.getElementById('discordEnabled').checked = data.discord.enabled;
    document.getElementById('discordWebhookUrl').value = data.discord.webhook_url || '';
    document.getElementById('discordUsername').value = data.discord.username || '';
    document.getElementById('discordAvatarUrl').value = data.discord.avatar_url || '';

    // Teams
    document.getElementById('teamsEnabled').checked = data.teams.enabled;
    document.getElementById('teamsWebhookUrl').value = data.teams.webhook_url || '';

    toggleConfigSections();
}

async function saveSettings() {
    const receivers = [];
    if (document.getElementById('receiverSlack').checked) receivers.push('slack');
    if (document.getElementById('receiverMail').checked) receivers.push('mail');
    if (document.getElementById('receiverDiscord').checked) receivers.push('discord');
    if (document.getElementById('receiverTeams').checked) receivers.push('teams');
    if (document.getElementById('receiverNone').checked) receivers.push('none');

    const settings = {
        notifications: {
            enabled: document.getElementById('notificationsEnabled').checked,
            receivers: receivers,
            cooldown_minutes: parseInt(document.getElementById('cooldownMinutes').value) || 0
        },
        slack: {
            enabled: document.getElementById('slackEnabled').checked,
            webhook_url: document.getElementById('slackWebhookUrl').value,
            channel: document.getElementById('slackChannel').value,
            username: document.getElementById('slackUsername').value,
            icon_emoji: document.getElementById('slackIconEmoji').value
        },
        mail: {
            enabled: document.getElementById('mailEnabled').checked,
            to: document.getElementById('mailTo').value,
            from: document.getElementById('mailFrom').value,
            subject_prefix: document.getElementById('mailSubjectPrefix').value
        },
        discord: {
            enabled: document.getElementById('discordEnabled').checked,
            webhook_url: document.getElementById('discordWebhookUrl').value,
            username: document.getElementById('discordUsername').value,
            avatar_url: document.getElementById('discordAvatarUrl').value
        },
        teams: {
            enabled: document.getElementById('teamsEnabled').checked,
            webhook_url: document.getElementById('teamsWebhookUrl').value
        }
    };

    try {
        const response = await fetch(`${API_BASE}/settings`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${token}`,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(settings)
        });

        const result = await response.json();

        if (result.success) {
            showNotification('Settings saved successfully!', 'success');
        } else {
            showNotification(result.message || 'Failed to save settings', 'error');
        }
    } catch (error) {
        console.error('Error saving settings:', error);
        showNotification('Failed to save settings', 'error');
    }
}

async function testNotification(receiver) {
    try {
        const response = await fetch(`${API_BASE}/settings/test-notification`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${token}`,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ receiver: receiver })
        });

        const result = await response.json();

        if (result.success) {
            showNotification(`Test notification sent to ${receiver}!`, 'success');
        } else {
            showNotification(result.message || 'Failed to send test notification', 'error');
        }
    } catch (error) {
        console.error('Error testing notification:', error);
        showNotification('Failed to send test notification', 'error');
    }
}

function resetSettings() {
    if (confirm('Are you sure you want to reset all settings to defaults?')) {
        location.reload();
    }
}

function showNotification(message, type = 'info') {
    // Simple notification - you can enhance this with a toast library
    const bgColor = type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-blue-500';
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 ${bgColor} text-white px-6 py-3 rounded-lg shadow-lg z-50`;
    notification.textContent = message;
    document.body.appendChild(notification);

    setTimeout(() => {
        notification.remove();
    }, 3000);
}
</script>
@endsection
