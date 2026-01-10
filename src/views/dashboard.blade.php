@extends('slack-notifier::layouts.app')

@section('content')
<div class="space-y-6">
            <!-- Filters Section -->
    <div class="bg-stone-100 dark:bg-slate-800 rounded-lg p-6">
        <h2 class="text-lg font-semibold text-stone-900 dark:text-slate-100 mb-4">Filters</h2>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Time Range</label>
                <select id="timeRange" class="w-full px-3 py-2 border border-stone-300 dark:border-slate-600 rounded-md bg-stone-100 dark:bg-slate-700 text-stone-900 dark:text-slate-100">
                            <option value="1">Last Hour</option>
                            <option value="24" selected>Last 24 Hours</option>
                            <option value="168">Last 7 Days</option>
                            <option value="720">Last 30 Days</option>
                        </select>
                    </div>
                    <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">Search</label>
                <input type="text" id="searchInput" placeholder="Search errors..." class="w-full px-3 py-2 border border-stone-300 dark:border-slate-600 rounded-md bg-stone-100 dark:bg-slate-700 text-stone-900 dark:text-slate-100">
                    </div>
                    <div>
                <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-2">File</label>
                <input type="text" id="fileInput" placeholder="Filter by file..." class="w-full px-3 py-2 border border-stone-300 dark:border-slate-600 rounded-md bg-stone-100 dark:bg-slate-700 text-stone-900 dark:text-slate-100">
                    </div>
            <div class="flex items-end space-x-2">
                <button id="applyFilters" class="px-4 py-2 bg-primary-600 text-white rounded-md hover:bg-primary-700 transition-colors">
                        Apply Filters
                    </button>
                <button id="clearFilters" class="px-4 py-2 text-stone-600 dark:text-slate-400 hover:text-stone-900 dark:hover:text-slate-100 transition-colors">
                        Clear All
                    </button>
            </div>
                </div>
            </div>

    <!-- Summary Statistics -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-stone-100 dark:bg-slate-800 rounded-lg p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                    <svg class="h-8 w-8 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                    <p class="text-sm font-medium text-stone-600 dark:text-slate-400">Total Errors</p>
                    <p id="totalErrors" class="text-2xl font-bold text-stone-900 dark:text-slate-100">0</p>
                        </div>
                    </div>
                </div>

        <div class="bg-stone-100 dark:bg-slate-800 rounded-lg p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                    <svg class="h-8 w-8 text-yellow-600 dark:text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                    <p class="text-sm font-medium text-stone-600 dark:text-slate-400">Unique Errors</p>
                    <p id="uniqueErrors" class="text-2xl font-bold text-stone-900 dark:text-slate-100">0</p>
                        </div>
                    </div>
                </div>

        <div class="bg-stone-100 dark:bg-slate-800 rounded-lg p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                    <svg class="h-8 w-8 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                    <p class="text-sm font-medium text-stone-600 dark:text-slate-400">Error Rate</p>
                    <p id="errorRate" class="text-2xl font-bold text-stone-900 dark:text-slate-100">0.00/hr</p>
                        </div>
                    </div>
                </div>

        <div class="bg-stone-100 dark:bg-slate-800 rounded-lg p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                    <svg class="h-8 w-8 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                    <p class="text-sm font-medium text-stone-600 dark:text-slate-400">Last Error</p>
                    <p id="lastError" class="text-2xl font-bold text-stone-900 dark:text-slate-100">Never</p>
                        </div>
                    </div>
                </div>
            </div>

    <!-- Recent Errors Section -->
    <div class="bg-stone-100 dark:bg-slate-800 rounded-lg">
        <div class="px-6 py-4 border-b border-stone-200 dark:border-slate-700">
            <div class="flex justify-between items-center">
                <h2 class="text-lg font-semibold text-stone-900 dark:text-slate-100">Recent Errors</h2>
                <a href="{{ route('bugbell.errors') }}" class="px-4 py-2 bg-primary-600 text-white rounded-md hover:bg-primary-700 transition-colors">
                    View All Errors
                </a>
            </div>
                </div>
                <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200 dark:divide-slate-700">
                <thead class="bg-stone-200 dark:bg-slate-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 dark:text-slate-300 uppercase tracking-wider">Error</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 dark:text-slate-300 uppercase tracking-wider">File</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 dark:text-slate-300 uppercase tracking-wider">Time</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 dark:text-slate-300 uppercase tracking-wider sticky right-0 bg-stone-200 dark:bg-slate-700">Actions</th>
                            </tr>
                        </thead>
                <tbody id="errorsTableBody" class="bg-stone-100 dark:bg-slate-800 divide-y divide-stone-200 dark:divide-slate-700">
                    <tr>
                        <td colspan="4" class="px-6 py-4 text-center text-stone-500 dark:text-slate-400">No errors found</td>
                    </tr>
                        </tbody>
                    </table>
        </div>
        <div class="px-6 py-4 border-t border-stone-200 dark:border-slate-700">
            <div class="hidden flex justify-between items-center">
                <div class="text-sm text-stone-500 dark:text-slate-400">
                    {{-- Showing <span id="showingStart">0</span> to <span id="showingEnd">0</span> of <span id="totalCount">0</span> errors --}}
                </div>
                <div class="flex space-x-2">
                    <button id="prevPage" class="hidden px-3 py-1 text-sm bg-stone-200 dark:bg-slate-700 text-stone-700 dark:text-slate-300 rounded hover:bg-stone-300 dark:hover:bg-slate-600 transition-colors disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                        Previous
                    </button>
                    <button id="nextPage" class="hidden px-3 py-1 text-sm bg-stone-200 dark:bg-slate-700 text-stone-700 dark:text-slate-300 rounded hover:bg-stone-300 dark:hover:bg-slate-600 transition-colors disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                        Next
                    </button>
                </div>
            </div>
        </div>
    </div>
                </div>

<!-- Error Details Modal -->
<div id="errorModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-stone-100 dark:bg-slate-800 rounded-lg max-w-4xl w-full max-h-screen overflow-y-auto">
            <div class="px-6 py-4 border-b border-stone-200 dark:border-slate-700">
                <div class="flex justify-between items-center">
                    <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100">Error Details</h3>
                    <button id="closeModal" class="text-stone-400 hover:text-stone-600 dark:text-slate-400 dark:hover:text-slate-200">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
            <div id="errorDetails" class="px-6 py-4">
                <!-- Error details will be populated here -->
                </div>
            </div>
        </div>
    </div>

    <script>
        class ErrorMonitorDashboard {
            constructor() {
        this.currentPage = 1;
        this.perPage = 10;
                this.currentFilters = {
                    hours: 24,
                    search: '',
                    file: ''
                };
                this.init();
            }

    async init() {
        await this.checkAuth();
                this.setupEventListeners();
        this.loadDashboardData();
        this.setupAutoRefresh();
    }

    async checkAuth() {
        const token = localStorage.getItem('error_monitor_token');
        if (!token) {
            window.location.href = '{{ route("bugbell.login") }}';
                    return;
                }

        try {
            const response = await this.apiCall('/auth/validate', { method: 'POST' });
            if (!response.success) {
                    localStorage.removeItem('error_monitor_token');
                window.location.href = '{{ route("bugbell.login") }}';
            }
        } catch (error) {
            localStorage.removeItem('error_monitor_token');
            window.location.href = '{{ route("bugbell.login") }}';
        }
            }

            setupEventListeners() {
        // Filter controls
        document.getElementById('applyFilters').addEventListener('click', () => this.applyFilters());
        document.getElementById('clearFilters').addEventListener('click', () => this.clearFilters());

        // Pagination
        document.getElementById('prevPage').addEventListener('click', () => this.previousPage());
        document.getElementById('nextPage').addEventListener('click', () => this.nextPage());

        // Modal
        document.getElementById('closeModal').addEventListener('click', () => this.closeModal());

        // Enter key on search inputs
        document.getElementById('searchInput').addEventListener('keypress', (e) => {
            if (e.key === 'Enter') this.applyFilters();
        });
        document.getElementById('fileInput').addEventListener('keypress', (e) => {
            if (e.key === 'Enter') this.applyFilters();
        });
    }

    async loadDashboardData() {
        try {
            const [statsResponse, errorsResponse] = await Promise.all([
                this.apiCall('/stats'),
                this.apiCall('/recent?limit=5')
            ]);

            if (statsResponse.success) {
                this.updateStats(statsResponse.data);
            }

            if (errorsResponse.success) {
                this.updateErrorsTable(errorsResponse.data);
            }
                } catch (error) {
            console.error('Failed to load dashboard data:', error);
        }
    }

            updateStats(stats) {
                document.getElementById('totalErrors').textContent = stats.total_errors || 0;
                document.getElementById('uniqueErrors').textContent = stats.unique_errors || 0;
                document.getElementById('errorRate').textContent = `${(stats.error_rate || 0).toFixed(2)}/hr`;
                document.getElementById('lastError').textContent = stats.last_error || 'Never';
            }

            updateErrorsTable(errors) {
                const tbody = document.getElementById('errorsTableBody');

                if (!errors || errors.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="px-6 py-4 text-center text-stone-500 dark:text-slate-400">No errors found</td></tr>';
                    return;
                }

        tbody.innerHTML = errors.map(error => `
            <tr class="hover:bg-stone-200 dark:hover:bg-slate-700">
                <td class="px-6 py-4">
                    <div class="text-sm text-stone-900 dark:text-slate-100 font-medium">${this.truncateText(error.message, 50)}</div>
                    <div class="text-sm text-stone-500 dark:text-slate-400">Code: ${error.code || 'N/A'}</div>
                        </td>
                <td class="px-6 py-4 text-sm text-stone-500 dark:text-slate-400">${this.truncateText(error.file, 30)}</td>
                <td class="px-6 py-4 text-sm text-stone-500 dark:text-slate-400">${this.formatTime(error.occurred_at)}</td>
                <td class="px-6 py-4 text-sm sticky right-0 bg-stone-100 dark:bg-slate-800">
                    <button onclick="dashboard.showErrorDetails('${error.id}')" class="text-primary-600 hover:text-primary-700 dark:text-primary-400 dark:hover:text-primary-300">
                        Details
                            </button>
                        </td>
            </tr>
        `).join('');
    }

    async applyFilters() {
        this.currentFilters.hours = parseInt(document.getElementById('timeRange').value);
        this.currentFilters.search = document.getElementById('searchInput').value;
        this.currentFilters.file = document.getElementById('fileInput').value;

        await this.loadDashboardData();
    }

    clearFilters() {
        document.getElementById('timeRange').value = '24';
        document.getElementById('searchInput').value = '';
        document.getElementById('fileInput').value = '';

        this.currentFilters = {
            hours: 24,
            search: '',
            file: ''
        };

        this.loadDashboardData();
    }

    previousPage() {
        if (this.currentPage > 1) {
            this.currentPage--;
            this.loadDashboardData();
        }
    }

    nextPage() {
        this.currentPage++;
        this.loadDashboardData();
            }

            async showErrorDetails(errorId) {
                try {
                    const response = await this.apiCall(`/error/${errorId}`);
            if (response.success) {
                this.displayErrorModal(response.data);
            }
        } catch (error) {
            console.error('Failed to load error details:', error);
        }
    }

    displayErrorModal(error) {
        const modal = document.getElementById('errorModal');
        const details = document.getElementById('errorDetails');

        details.innerHTML = `
                        <div class="space-y-4">
                            <div>
                    <h4 class="text-sm font-medium text-stone-700 dark:text-slate-300">Message</h4>
                    <p class="mt-1 text-sm text-stone-900 dark:text-slate-100">${error.message}</p>
                            </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                        <h4 class="text-sm font-medium text-stone-700 dark:text-slate-300">File</h4>
                        <p class="mt-1 text-sm text-stone-900 dark:text-slate-100">${error.file}</p>
                                </div>
                                <div>
                        <h4 class="text-sm font-medium text-stone-700 dark:text-slate-300">Line</h4>
                        <p class="mt-1 text-sm text-stone-900 dark:text-slate-100">${error.line}</p>
                            </div>
                            <div>
                        <h4 class="text-sm font-medium text-stone-700 dark:text-slate-300">Code</h4>
                        <p class="mt-1 text-sm text-stone-900 dark:text-slate-100">${error.code || 'N/A'}</p>
                                </div>
                                <div>
                        <h4 class="text-sm font-medium text-stone-700 dark:text-slate-300">Time</h4>
                        <p class="mt-1 text-sm text-stone-900 dark:text-slate-100">${this.formatTime(error.occurred_at)}</p>
                                </div>
                            </div>
                            <div>
                    <h4 class="text-sm font-medium text-stone-700 dark:text-slate-300">Stack Trace</h4>
                    <pre class="mt-1 text-xs text-stone-900 dark:text-slate-100 bg-stone-200 dark:bg-slate-700 p-3 rounded overflow-x-auto">${error.trace}</pre>
                            </div>
                        </div>
                    `;

        modal.classList.remove('hidden');
            }

            closeModal() {
                document.getElementById('errorModal').classList.add('hidden');
            }

    setupAutoRefresh() {
        setInterval(() => {
            this.loadDashboardData();
        }, 30000); // Refresh every 30 seconds
    }

    async apiCall(endpoint, options = {}) {
        const token = localStorage.getItem('error_monitor_token');
        const defaultOptions = {
            headers: {
                'Authorization': `Bearer ${token}`,
                'Content-Type': 'application/json',
            },
        };

        const response = await fetch(`/api/error-logs${endpoint}`, { ...defaultOptions, ...options });
        return await response.json();
            }

            truncateText(text, maxLength) {
        if (!text) return 'N/A';
        return text.length > maxLength ? text.substring(0, maxLength) + '...' : text;
    }

    formatTime(timestamp) {
        if (!timestamp) return 'N/A';
        return new Date(timestamp).toLocaleString();
    }
}

// Initialize dashboard
const dashboard = new ErrorMonitorDashboard();
    </script>
@endsection
