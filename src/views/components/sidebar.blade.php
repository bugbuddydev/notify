<!-- Sidebar Component -->
<div class="hidden lg:block w-64 bg-stone-50 dark:bg-slate-900 border-r border-stone-200 dark:border-slate-700">
    <div class="p-4">
        <!-- Quick Actions -->
        <div class="mb-6">
            <h3 class="text-sm font-semibold text-stone-700 dark:text-slate-300 mb-3">Quick Actions</h3>
            <div class="space-y-2">
                <button
                    onclick="clearAllLogs()"
                    class="w-full flex items-center px-3 py-2 text-sm text-stone-700 dark:text-slate-300 hover:bg-stone-200 dark:hover:bg-slate-800 rounded-md transition-colors"
                >
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                    Clear All Logs
                </button>
                <button
                    onclick="exportData()"
                    class="w-full flex items-center px-3 py-2 text-sm text-stone-700 dark:text-slate-300 hover:bg-stone-200 dark:hover:bg-slate-800 rounded-md transition-colors"
                >
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Export Data
                </button>
                <button
                    onclick="refreshData()"
                    class="w-full flex items-center px-3 py-2 text-sm text-stone-700 dark:text-slate-300 hover:bg-stone-200 dark:hover:bg-slate-800 rounded-md transition-colors"
                >
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    Refresh Data
                </button>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="mb-6">
            <h3 class="text-sm font-semibold text-stone-700 dark:text-slate-300 mb-3">Recent Activity</h3>
            <div class="space-y-2" id="recentActivity">
                <div class="text-sm text-stone-500 dark:text-slate-400">Loading...</div>
            </div>
        </div>

        <!-- System Info -->
        <div>
            <h3 class="text-sm font-semibold text-stone-700 dark:text-slate-300 mb-3">System Info</h3>
            <div class="space-y-2 text-xs text-stone-600 dark:text-slate-400">
                <div class="flex justify-between">
                    <span>PHP Version:</span>
                    <span>{{ phpversion() }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Laravel:</span>
                    <span>{{ app()->version() }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Environment:</span>
                    <span>{{ app()->environment() }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Database:</span>
                    <span>SQLite</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Quick action functions
    function clearAllLogs() {
        if (confirm('Are you sure you want to clear all error logs? This action cannot be undone.')) {
            fetch('/api/error-logs/clear-all-logs', {
                method: 'DELETE',
                headers: {
                    'Authorization': 'Bearer ' + localStorage.getItem('error_monitor_token'),
                    'Content-Type': 'application/json',
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('All logs cleared successfully');
                    window.location.reload();
                } else {
                    alert('Failed to clear logs: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to clear logs');
            });
        }
    }

    function exportData() {
        fetch('/api/error-logs/export/all', {
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('error_monitor_token'),
            }
        })
        .then(response => response.blob())
        .then(blob => {
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'error-logs-' + new Date().toISOString().split('T')[0] + '.csv';
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to export data');
        });
    }

    function refreshData() {
        window.location.reload();
    }

    // Load quick stats
    function loadQuickStats() {
        fetch('/api/error-logs/stats', {
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('error_monitor_token'),
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('todayErrors').textContent = data.data.today_count || 0;
                document.getElementById('criticalErrors').textContent = data.data.critical_count || 0;
            }
        })
        .catch(error => {
            console.error('Error loading stats:', error);
        });
    }

    // Load recent activity
    function loadRecentActivity() {
        fetch('/api/error-logs/recent?limit=5', {
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('error_monitor_token'),
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data.length > 0) {
                const activityHtml = data.data.map(error => `
                    <div class="text-xs text-stone-600 dark:text-slate-400 border-l-2 border-stone-300 dark:border-slate-600 pl-2">
                        <div class="font-medium text-stone-700 dark:text-slate-300">${error.message.substring(0, 30)}...</div>
                        <div>${new Date(error.occurred_at).toLocaleTimeString()}</div>
                    </div>
                `).join('');
                document.getElementById('recentActivity').innerHTML = activityHtml;
            } else {
                document.getElementById('recentActivity').innerHTML = '<div class="text-sm text-stone-500 dark:text-slate-400">No recent activity</div>';
            }
        })
        .catch(error => {
            console.error('Error loading activity:', error);
            document.getElementById('recentActivity').innerHTML = '<div class="text-sm text-red-500">Failed to load activity</div>';
        });
    }

    // Load data when page loads
    document.addEventListener('DOMContentLoaded', function() {
        loadQuickStats();
        loadRecentActivity();
    });
</script>
