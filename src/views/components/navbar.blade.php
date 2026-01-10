<!-- BUG BELL Navbar Component -->
<nav class="bg-stone-100 dark:bg-slate-800 shadow-sm border-b border-stone-200 dark:border-slate-700">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <!-- Left side - Logo and Navigation Links -->
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <h1 class="text-xl font-bold text-stone-900 dark:text-slate-100">
                        🚨 BUG BELL
                    </h1>
                </div>

                <!-- Navigation Links -->
                <div class="hidden md:block ml-10">
                    <div class="flex items-baseline space-x-4">
                        <a href="{{ route('bugbell.dashboard') }}"
                           class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('bugbell.dashboard') ? 'bg-stone-200 dark:bg-slate-700 text-stone-900 dark:text-slate-100' : 'text-stone-600 dark:text-slate-300 hover:text-stone-900 dark:hover:text-slate-100 hover:bg-stone-200 dark:hover:bg-slate-700' }} transition-colors">
                            Dashboard
                        </a>
                        <a href="{{ route('bugbell.errors') }}"
                           class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('bugbell.errors') ? 'bg-stone-200 dark:bg-slate-700 text-stone-900 dark:text-slate-100' : 'text-stone-600 dark:text-slate-300 hover:text-stone-900 dark:hover:text-slate-100 hover:bg-stone-200 dark:hover:bg-slate-700' }} transition-colors">
                            All Errors
                        </a>
                        <a href="{{ route('bugbell.analytics') }}"
                           class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('bugbell.analytics') ? 'bg-stone-200 dark:bg-slate-700 text-stone-900 dark:text-slate-100' : 'text-stone-600 dark:text-slate-300 hover:text-stone-900 dark:hover:text-slate-100 hover:bg-stone-200 dark:hover:bg-slate-700' }} transition-colors">
                            Analytics
                        </a>
                        <a href="{{ route('bugbell.settings') }}"
                           class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('bugbell.settings') ? 'bg-stone-200 dark:bg-slate-700 text-stone-900 dark:text-slate-100' : 'text-stone-600 dark:text-slate-300 hover:text-stone-900 dark:hover:text-slate-100 hover:bg-stone-200 dark:hover:bg-slate-700' }} transition-colors">
                            Settings
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right side - Actions -->
            <div class="flex items-center space-x-4">
                <!-- Status Indicator -->
                <div class="hidden sm:flex items-center space-x-2">
                    <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                    <span class="text-xs text-stone-600 dark:text-slate-400">Live</span>
                </div>

                <!-- Theme Toggle -->
                <button
                    onclick="toggleTheme()"
                    class="theme-toggle p-2 rounded-lg bg-stone-200 dark:bg-slate-700 hover:bg-stone-300 dark:hover:bg-slate-600 transition-colors"
                    title="Toggle theme"
                >
                    <svg class="sun-icon w-5 h-5 text-stone-700 dark:text-slate-300" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd"></path>
                    </svg>
                    <svg class="moon-icon w-5 h-5 text-stone-700 dark:text-slate-300" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path>
                    </svg>
                </button>

                <!-- Refresh Button -->
                <button
                    id="refreshButton"
                    class="p-2 rounded-lg bg-stone-200 dark:bg-slate-700 hover:bg-stone-300 dark:hover:bg-slate-600 transition-colors"
                    title="Refresh data"
                >
                    <svg class="w-5 h-5 text-stone-700 dark:text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                </button>

                <!-- User Menu -->
                <div class="relative" x-data="{ open: false }">
                    <button
                        @click="open = !open"
                        class="flex items-center space-x-2 p-2 rounded-lg bg-stone-200 dark:bg-slate-700 hover:bg-stone-300 dark:hover:bg-slate-600 transition-colors"
                    >
                        <svg class="w-5 h-5 text-stone-700 dark:text-slate-300" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path>
                        </svg>
                        <span class="text-sm font-medium text-stone-700 dark:text-slate-300">{{ auth()->user() ?? 'Admin' }}</span>
                        <svg class="w-4 h-4 text-stone-700 dark:text-slate-300" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                        </svg>
                    </button>

                    <!-- Dropdown Menu -->
                    <div
                        x-show="open"
                        @click.away="open = false"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute right-0 mt-2 w-48 bg-stone-100 dark:bg-slate-700 rounded-md shadow-lg py-1 z-50"
                        style="display: none;"
                    >
                        <a href="{{ route('bugbell.profile') }}" class="block px-4 py-2 text-sm text-stone-700 dark:text-slate-300 hover:bg-stone-200 dark:hover:bg-slate-600">
                            Profile
                        </a>
                        <a href="{{ route('bugbell.settings') }}" class="block px-4 py-2 text-sm text-stone-700 dark:text-slate-300 hover:bg-stone-200 dark:hover:bg-slate-600">
                            Settings
                        </a>
                        <hr class="my-1 border-stone-300 dark:border-slate-600">
                        <button onclick="performLogout()" class="block w-full text-left px-4 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-stone-200 dark:hover:bg-slate-600">
                            Logout
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile Navigation -->
        <div class="md:hidden">
            <div class="px-2 pt-2 pb-3 space-y-1 sm:px-3">
                <a href="{{ route('bugbell.dashboard') }}"
                   class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('bugbell.dashboard') ? 'bg-stone-200 dark:bg-slate-700 text-stone-900 dark:text-slate-100' : 'text-stone-600 dark:text-slate-300 hover:text-stone-900 dark:hover:text-slate-100 hover:bg-stone-200 dark:hover:bg-slate-700' }} transition-colors">
                    Dashboard
                </a>
                <a href="{{ route('bugbell.errors') }}"
                   class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('bugbell.errors') ? 'bg-stone-200 dark:bg-slate-700 text-stone-900 dark:text-slate-100' : 'text-stone-600 dark:text-slate-300 hover:text-stone-900 dark:hover:text-slate-100 hover:bg-stone-200 dark:hover:bg-slate-700' }} transition-colors">
                    All Errors
                </a>
                <a href="{{ route('bugbell.analytics') }}"
                   class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('bugbell.analytics') ? 'bg-stone-200 dark:bg-slate-700 text-stone-900 dark:text-slate-100' : 'text-stone-600 dark:text-slate-300 hover:text-stone-900 dark:hover:text-slate-100 hover:bg-stone-200 dark:hover:bg-slate-700' }} transition-colors">
                    Analytics
                </a>
                <a href="{{ route('bugbell.settings') }}"
                   class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('bugbell.settings') ? 'bg-stone-200 dark:bg-slate-700 text-stone-900 dark:text-slate-100' : 'text-stone-600 dark:text-slate-300 hover:text-stone-900 dark:hover:text-slate-100 hover:bg-stone-200 dark:hover:bg-slate-700' }} transition-colors">
                    Settings
                </a>
            </div>
        </div>
    </div>
</nav>

<script>
    // Refresh button functionality
    const refreshButton = document.getElementById('refreshButton');
    refreshButton.addEventListener('click', () => {
        // Add loading state
        refreshButton.disabled = true;
        refreshButton.innerHTML = `
            <svg class="w-5 h-5 text-stone-700 dark:text-slate-300 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
        `;

        // Reload the page after a short delay
        setTimeout(() => {
            window.location.reload();
        }, 500);
    });
</script>
