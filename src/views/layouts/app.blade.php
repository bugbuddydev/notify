<!DOCTYPE html>
<html lang="en" id="html-root">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BUG BELL - Slack Notifier</title>

    <!-- Tailwind CSS -->
    <!-- Local Assets -->
    <script src="{{ asset('vendor/bugbell/js/tailwindcss.js') }}"></script>
    <script src="{{ asset('vendor/bugbell/js/chart.min.js') }}"></script>
    <script defer src="{{ asset('vendor/bugbell/js/alpine.min.js') }}"></script>



    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        [x-cloak] { display: none !important; }

        .fade-in {
            animation: fadeIn 0.3s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .loading-spinner {
            border: 2px solid #f3f3f3;
            border-top: 2px solid #3b82f6;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="bg-stone-50 dark:bg-slate-900 text-stone-900 dark:text-slate-100 transition-colors duration-200">
    <div class="min-h-screen">
        <!-- Navigation -->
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
                                <a href="{{ route('bugbell.system-logs') }}"
                                   class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('bugbell.system-logs') ? 'bg-stone-200 dark:bg-slate-700 text-stone-900 dark:text-slate-100' : 'text-stone-600 dark:text-slate-300 hover:text-stone-900 dark:hover:text-slate-100 hover:bg-stone-200 dark:hover:bg-slate-700' }} transition-colors">
                                    System Logs
                                </a>
                                {{-- <a href="{{ route('bugbell.analytics') }}"
                                   class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('bugbell.analytics') ? 'bg-stone-200 dark:bg-slate-700 text-stone-900 dark:text-slate-100' : 'text-stone-600 dark:text-slate-300 hover:text-stone-900 dark:hover:text-slate-100 hover:bg-stone-200 dark:hover:bg-slate-700' }} transition-colors">
                                    Analytics
                                </a> --}}
                                <a href="{{ route('bugbell.settings') }}"
                                   class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('bugbell.settings') ? 'bg-stone-200 dark:bg-slate-700 text-stone-900 dark:text-slate-100' : 'text-stone-600 dark:text-slate-300 hover:text-stone-900 dark:hover:text-slate-100 hover:bg-stone-200 dark:hover:bg-slate-700' }} transition-colors">
                                    Settings
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Right side - Actions -->
                    <div class="flex items-center space-x-4">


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
                                {{-- <a href="{{ route('bugbell.profile') }}" class="block px-4 py-2 text-sm text-stone-700 dark:text-slate-300 hover:bg-stone-200 dark:hover:bg-slate-600">
                                    Profile
                                </a> --}}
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
                        <a href="{{ route('bugbell.system-logs') }}"
                           class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('bugbell.system-logs') ? 'bg-stone-200 dark:bg-slate-700 text-stone-900 dark:text-slate-100' : 'text-stone-600 dark:text-slate-300 hover:text-stone-900 dark:hover:text-slate-100 hover:bg-stone-200 dark:hover:bg-slate-700' }} transition-colors">
                            System Logs
                        </a>
                        {{-- <a href="{{ route('bugbell.analytics') }}"
                           class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('bugbell.analytics') ? 'bg-stone-200 dark:bg-slate-700 text-stone-900 dark:text-slate-100' : 'text-stone-600 dark:text-slate-300 hover:text-stone-900 dark:hover:text-slate-100 hover:bg-stone-200 dark:hover:bg-slate-700' }} transition-colors">
                            Analytics
                        </a> --}}
                        <a href="{{ route('bugbell.settings') }}"
                           class="block px-3 py-2 rounded-md text-base font-medium {{ request()->routeIs('bugbell.settings') ? 'bg-stone-200 dark:bg-slate-700 text-stone-900 dark:text-slate-100' : 'text-stone-600 dark:text-slate-300 hover:text-stone-900 dark:hover:text-slate-100 hover:bg-stone-200 dark:hover:bg-slate-700' }} transition-colors">
                            Settings
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Main Content with Sidebar -->
        <div class="flex min-h-0 min-w-0">
            @include('slack-notifier::components.sidebar')

            <main class="min-h-0 min-w-0 flex-1 overflow-x-hidden py-6 px-4 sm:px-6 lg:px-8">
                <!-- Breadcrumb -->
                @include('slack-notifier::components.breadcrumb')

                <!-- Page Content -->
                <div class="mt-4 min-h-0 min-w-0 @if(request()->routeIs('bugbell.system-logs')) overflow-hidden @endif">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <!-- Theme Management Script -->
    <script>
        // Initialize theme from localStorage on page load
        (function() {
            const theme = localStorage.getItem('theme') || 'light';
            const htmlElement = document.getElementById('html-root');

            if (theme === 'dark') {
                htmlElement.classList.add('dark');
            } else {
                htmlElement.classList.remove('dark');
            }
        })();

        // Global theme toggle function
        function toggleTheme() {
            const htmlElement = document.getElementById('html-root');
            const isDark = htmlElement.classList.contains('dark');

            if (isDark) {
                htmlElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                htmlElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }

            // Update theme toggle button icons if they exist
            updateThemeToggleIcons();
        }

        // Update theme toggle button icons
        function updateThemeToggleIcons() {
            const isDark = document.getElementById('html-root').classList.contains('dark');
            const sunIcons = document.querySelectorAll('.theme-toggle .sun-icon');
            const moonIcons = document.querySelectorAll('.theme-toggle .moon-icon');

            sunIcons.forEach(icon => {
                icon.style.display = isDark ? 'block' : 'none';
            });

            moonIcons.forEach(icon => {
                icon.style.display = isDark ? 'none' : 'block';
            });
        }

        // Initialize theme toggle icons when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            updateThemeToggleIcons();
        });

        // Auto-refresh functionality can be implemented per page as needed
        // Global refresh interval: {{ $config['ui']['refresh_interval'] ?? 30 }} seconds

        // Logout function - POST request to clear session and token
        async function performLogout() {
            try {
                const token = localStorage.getItem('error_monitor_token');
                
                await fetch('/api/error-logs/auth/logout', {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'Content-Type': 'application/json',
                    },
                    credentials: 'include'
                });
            } catch (error) {
                console.error('Logout error:', error);
            } finally {
                // Always clear local storage and redirect
                localStorage.removeItem('error_monitor_token');
                localStorage.removeItem('error_monitor_user');
                window.location.href = '{{ route("bugbell.login") }}';
            }
        }
    </script>
</body>
</html>
