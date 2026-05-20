@extends('slack-notifier::layouts.app')

@section('content')
<!-- Settings Header -->
<div class="mb-8">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-stone-900 dark:text-slate-100">Settings</h1>
            <p class="text-stone-600 dark:text-slate-400 mt-1">
                Configure your error notification preferences and integrations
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

<div class="space-y-6 max-w-4xl mx-auto">
    <!-- Global Settings Card -->
    <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700">
        <div class="px-6 py-4 border-b border-stone-200 dark:border-slate-700">
            <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100">General Preferences</h3>
        </div>
        <div class="p-6 space-y-6">
            <!-- Master Switch -->
            <div class="flex items-center justify-between">
                <div>
                    <label class="text-sm font-medium text-stone-900 dark:text-slate-100">Enable ALL Notifications</label>
                    <p class="text-xs text-stone-500 dark:text-slate-400 mt-1">Master switch to pause or resume all outgoing alerts</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" id="notificationsEnabled" class="sr-only peer" checked>
                    <div class="w-11 h-6 bg-stone-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:peer-focus:ring-indigo-800 rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-stone-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                </label>
            </div>

            <!-- Cooldown -->
            <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Notification Cooldown</label>
                <div class="flex items-center space-x-3">
                    <input type="number" id="cooldownMinutes" value="30" min="0" max="1440" class="w-24 border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <span class="text-sm text-stone-600 dark:text-slate-400">minutes</span>
                </div>
                <p class="text-xs text-stone-500 dark:text-slate-400 mt-1">Prevents spamming by waiting this long before sending another alert for the same error.</p>
            </div>
        </div>
    </div>

    <div class="border-t border-stone-200 dark:border-slate-700 my-8"></div>
    
    <h2 class="text-xl font-bold text-stone-900 dark:text-slate-100 mb-4">Integrations</h2>

    <!-- Accordion Container -->
    <div class="space-y-4">
        
        <!-- Slack Accordion -->
        <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 flex items-center justify-between cursor-pointer hover:bg-stone-50 dark:hover:bg-slate-700/50 transition-colors" onclick="toggleAccordion('slackConfig')">
                <div class="flex items-center space-x-4">
                    <div class="p-2 bg-stone-100 dark:bg-slate-700 rounded-lg">
                        <svg class="w-6 h-6 text-stone-700 dark:text-slate-300" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M5.042 15.165a2.528 2.528 0 0 1-2.52 2.523A2.528 2.528 0 0 1 0 15.165a2.527 2.527 0 0 1 2.522-2.52h2.52v2.52zM6.313 15.165a2.527 2.527 0 0 1 2.521-2.52 2.527 2.527 0 0 1 2.521 2.52v6.313A2.528 2.528 0 0 1 8.834 24a2.528 2.528 0 0 1-2.521-2.522v-6.313zM8.834 5.042a2.528 2.528 0 0 1-2.521-2.52A2.528 2.528 0 0 1 8.834 0a2.528 2.528 0 0 1 2.521 2.522v2.52h-2.52zM8.834 6.313a2.528 2.528 0 0 1 2.521 2.521 2.528 2.528 0 0 1-2.521 2.521H2.522A2.528 2.528 0 0 1 0 8.834a2.528 2.528 0 0 1 2.522-2.521h6.312zM18.956 8.834a2.528 2.528 0 0 1 2.522-2.521A2.528 2.528 0 0 1 24 8.834a2.528 2.528 0 0 1-2.522 2.521h-2.522V8.834zM17.688 8.834a2.528 2.528 0 0 1-2.522 2.521 2.527 2.527 0 0 1-2.522-2.521V2.522A2.527 2.527 0 0 1 15.165 0a2.528 2.528 0 0 1 2.522 2.522v6.312zM15.165 18.956a2.528 2.528 0 0 1 2.522 2.522A2.528 2.528 0 0 1 15.165 24a2.527 2.527 0 0 1-2.52-2.522v-2.522h2.52zM15.165 17.688a2.527 2.527 0 0 1-2.52-2.522 2.527 2.527 0 0 1 2.52-2.521h6.313A2.527 2.527 0 0 1 24 15.165a2.528 2.528 0 0 1-2.52 2.523h-6.315z"/>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-base font-semibold text-stone-900 dark:text-slate-100">Slack</h4>
                        <p class="text-xs text-stone-500 dark:text-slate-400">Send notifications to a Slack channel</p>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <label class="relative inline-flex items-center cursor-pointer" onclick="event.stopPropagation()">
                        <input type="checkbox" id="slackEnabled" class="sr-only peer">
                        <div class="w-11 h-6 bg-stone-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:peer-focus:ring-indigo-800 rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-stone-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                    <svg id="arrow-slackConfig" class="w-5 h-5 text-stone-400 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
            </div>
            <div id="slackConfig" class="hidden border-t border-stone-200 dark:border-slate-700 bg-stone-50 dark:bg-slate-800/50">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Webhook URL</label>
                        <input type="url" id="slackWebhookUrl" placeholder="https://hooks.slack.com/services/..." class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Channel</label>
                        <input type="text" id="slackChannel" placeholder="#errors" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Username</label>
                            <input type="text" id="slackUsername" placeholder="BugBell" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Icon Emoji</label>
                            <input type="text" id="slackIconEmoji" placeholder=":warning:" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>
                    <div class="pt-2">
                        <button onclick="testNotification('slack')" class="inline-flex items-center px-4 py-2 bg-white dark:bg-slate-700 border border-stone-300 dark:border-slate-600 hover:bg-stone-50 dark:hover:bg-slate-600 text-stone-700 dark:text-slate-200 text-sm font-medium rounded-lg transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                            Send Test Notification
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Email Accordion -->
        <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 overflow-hidden">
             <div class="px-6 py-4 flex items-center justify-between cursor-pointer hover:bg-stone-50 dark:hover:bg-slate-700/50 transition-colors" onclick="toggleAccordion('mailConfig')">
                <div class="flex items-center space-x-4">
                    <div class="p-2 bg-stone-100 dark:bg-slate-700 rounded-lg">
                        <svg class="w-6 h-6 text-stone-700 dark:text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-base font-semibold text-stone-900 dark:text-slate-100">Email</h4>
                        <p class="text-xs text-stone-500 dark:text-slate-400">Send notifications via email</p>
                    </div>
                </div>
                 <div class="flex items-center space-x-4">
                    <label class="relative inline-flex items-center cursor-pointer" onclick="event.stopPropagation()">
                        <input type="checkbox" id="mailEnabled" class="sr-only peer">
                        <div class="w-11 h-6 bg-stone-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:peer-focus:ring-indigo-800 rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-stone-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                    <svg id="arrow-mailConfig" class="w-5 h-5 text-stone-400 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
            </div>
            <div id="mailConfig" class="hidden border-t border-stone-200 dark:border-slate-700 bg-stone-50 dark:bg-slate-800/50">
                <div class="p-6 space-y-4">
                     <div>
                        <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Recipient Email</label>
                        <input type="email" id="mailTo" placeholder="admin@example.com" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">From Email</label>
                        <input type="email" id="mailFrom" placeholder="noreply@example.com" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Subject Prefix</label>
                        <input type="text" id="mailSubjectPrefix" placeholder="[BugBell Alert]" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                     <div class="pt-2">
                        <button onclick="testNotification('mail')" class="inline-flex items-center px-4 py-2 bg-white dark:bg-slate-700 border border-stone-300 dark:border-slate-600 hover:bg-stone-50 dark:hover:bg-slate-600 text-stone-700 dark:text-slate-200 text-sm font-medium rounded-lg transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                            Send Test Notification
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Discord Accordion -->
        <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 flex items-center justify-between cursor-pointer hover:bg-stone-50 dark:hover:bg-slate-700/50 transition-colors" onclick="toggleAccordion('discordConfig')">
                <div class="flex items-center space-x-4">
                     <div class="p-2 bg-stone-100 dark:bg-slate-700 rounded-lg">
                        <svg class="w-6 h-6 text-stone-700 dark:text-slate-300" viewBox="0 0 24 24" fill="currentColor">
                           <path d="M20.317 4.37a19.791 19.791 0 0 0-4.885-1.515.074.074 0 0 0-.079.037c-.21.375-.444.864-.608 1.25a18.27 18.27 0 0 0-5.487 0 12.64 12.64 0 0 0-.617-1.25.077.077 0 0 0-.079-.037A19.736 19.736 0 0 0 3.677 4.37a.07.07 0 0 0-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 0 0 .031.057 19.9 19.9 0 0 0 5.993 3.03.078.078 0 0 0 .084-.028 14.09 14.09 0 0 0 1.226-1.994.076.076 0 0 0-.041-.106 13.107 13.107 0 0 1-1.872-.892.077.077 0 0 1-.008-.128 10.2 10.2 0 0 0 .372-.292.074.074 0 0 1 .077-.01c3.928 1.793 8.18 1.793 12.062 0a.074.074 0 0 1 .078.01c.12.098.246.198.373.292a.077.077 0 0 1-.006.127 12.299 12.299 0 0 1-1.873.892.077.077 0 0 0-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 0 0 .084.028 19.839 19.839 0 0 0 6.002-3.03.077.077 0 0 0 .032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 0 0-.031-.03zM8.02 15.33c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.956-2.419 2.157-2.419 1.21 0 2.176 1.086 2.157 2.419 0 1.334-.956 2.419-2.157 2.419zm7.975 0c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.955-2.419 2.157-2.419 1.21 0 2.176 1.086 2.157 2.419 0 1.334-.946 2.419-2.157 2.419z"/>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-base font-semibold text-stone-900 dark:text-slate-100">Discord</h4>
                        <p class="text-xs text-stone-500 dark:text-slate-400">Send notifications to Discord</p>
                    </div>
                </div>
                 <div class="flex items-center space-x-4">
                    <label class="relative inline-flex items-center cursor-pointer" onclick="event.stopPropagation()">
                        <input type="checkbox" id="discordEnabled" class="sr-only peer">
                        <div class="w-11 h-6 bg-stone-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:peer-focus:ring-indigo-800 rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-stone-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                    <svg id="arrow-discordConfig" class="w-5 h-5 text-stone-400 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
            </div>
            <div id="discordConfig" class="hidden border-t border-stone-200 dark:border-slate-700 bg-stone-50 dark:bg-slate-800/50">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Webhook URL</label>
                        <input type="url" id="discordWebhookUrl" placeholder="https://discord.com/api/webhooks/..." class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Username</label>
                        <input type="text" id="discordUsername" placeholder="BugBell" class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                     <div>
                        <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Avatar URL (Optional)</label>
                        <input type="url" id="discordAvatarUrl" placeholder="https://..." class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                     <div class="pt-2">
                        <button onclick="testNotification('discord')" class="inline-flex items-center px-4 py-2 bg-white dark:bg-slate-700 border border-stone-300 dark:border-slate-600 hover:bg-stone-50 dark:hover:bg-slate-600 text-stone-700 dark:text-slate-200 text-sm font-medium rounded-lg transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                            Send Test Notification
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Microsoft Teams Accordion -->
        <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 overflow-hidden">
             <div class="px-6 py-4 flex items-center justify-between cursor-pointer hover:bg-stone-50 dark:hover:bg-slate-700/50 transition-colors" onclick="toggleAccordion('teamsConfig')">
                <div class="flex items-center space-x-4">
                     <div class="p-2 bg-stone-100 dark:bg-slate-700 rounded-lg">
                        <svg class="w-6 h-6 text-stone-700 dark:text-slate-300" viewBox="0 0 24 24" fill="currentColor">
                           <path d="M23.1 9.497c.504.606.9 1.415.9 2.503 0 1.088-.396 1.897-.9 2.503l-4.46 3.61c-1.35 1.09-3.24.195-3.24-1.532V7.419c0-1.728 1.89-2.622 3.24-1.533l4.46 3.61zM10.875 5.5l-6.75 3L.6 10.125C.225 10.312 0 10.625 0 11v11.5c0 .828.675 1.5 1.5 1.5h15.375c.825 0 1.5-.672 1.5-1.5v-15.5c0-.984-.96-1.703-1.875-1.406l-5.625 1.406zm-6 15.125v-2.25h10.875v2.25H4.875zm0-4.125v-2.25h10.875v2.25H4.875zm10.875-4.125H4.875v-1.666l10.875-2.084v3.75z"/>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-base font-semibold text-stone-900 dark:text-slate-100">Microsoft Teams</h4>
                        <p class="text-xs text-stone-500 dark:text-slate-400">Send notifications to Teams</p>
                    </div>
                </div>
                 <div class="flex items-center space-x-4">
                    <label class="relative inline-flex items-center cursor-pointer" onclick="event.stopPropagation()">
                        <input type="checkbox" id="teamsEnabled" class="sr-only peer">
                        <div class="w-11 h-6 bg-stone-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:peer-focus:ring-indigo-800 rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-stone-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                    <svg id="arrow-teamsConfig" class="w-5 h-5 text-stone-400 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
            </div>
            <div id="teamsConfig" class="hidden border-t border-stone-200 dark:border-slate-700 bg-stone-50 dark:bg-slate-800/50">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Webhook URL</label>
                        <input type="url" id="teamsWebhookUrl" placeholder="https://outlook.office.com/webhook/..." class="w-full border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                     <div class="pt-2">
                        <button onclick="testNotification('teams')" class="inline-flex items-center px-4 py-2 bg-white dark:bg-slate-700 border border-stone-300 dark:border-slate-600 hover:bg-stone-50 dark:hover:bg-slate-600 text-stone-700 dark:text-slate-200 text-sm font-medium rounded-lg transition-colors">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                            Send Test Notification
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const API_BASE = '/api/error-logs';
let token = localStorage.getItem('error_monitor_token');

document.addEventListener('DOMContentLoaded', function() {
    loadSettings();
});

function toggleAccordion(id) {
    const content = document.getElementById(id);
    const arrow = document.getElementById(`arrow-${id}`);
    
    if (content.classList.contains('hidden')) {
        content.classList.remove('hidden');
        arrow.style.transform = 'rotate(180deg)';
    } else {
        content.classList.add('hidden');
        arrow.style.transform = 'rotate(0deg)';
    }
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

    // We don't need to check "receivers" array explicitly anymore, as we rely on the individual flags
    // from the data object (e.g. data.slack.enabled).
    // However, if the API *only* returns enablement via the receivers array for some reason, we'd need to check that.
    // The current SettingsController returns 'enabled' for each provider in their respective objects, so we are good.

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
}

async function saveSettings() {
    const receivers = [];
    if (document.getElementById('slackEnabled').checked) receivers.push('slack');
    if (document.getElementById('mailEnabled').checked) receivers.push('mail');
    if (document.getElementById('discordEnabled').checked) receivers.push('discord');
    if (document.getElementById('teamsEnabled').checked) receivers.push('teams');
    
    // If NO receivers are checked, we might implicitly mean 'none'? 
    // Or we just send an empty array. The backend logic for 'none' was legacy.
    if (receivers.length === 0) receivers.push('none');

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

        if (response.ok && result.success) {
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
    const bgColor = type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-blue-500';
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 ${bgColor} text-white px-6 py-3 rounded-lg shadow-lg z-50 transition-opacity duration-300 transform translate-y-0`;
    notification.textContent = message;
    document.body.appendChild(notification);

    setTimeout(() => {
        notification.classList.add('opacity-0', '-translate-y-2');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}
</script>
@endsection
