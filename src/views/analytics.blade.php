@extends('slack-notifier::layouts.app')

@section('content')
<!-- Analytics Header -->
<div class="mb-8">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-stone-900 dark:text-slate-100">Analytics</h1>
            <p class="text-stone-600 dark:text-slate-400 mt-1">
                Detailed error analytics and insights
            </p>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="refreshAnalytics()" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                Refresh
            </button>
            <button onclick="exportAnalytics()" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                Export
            </button>
        </div>
    </div>
</div>

<!-- Time Range Filter -->
<div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 p-6 mb-6">
    <div class="flex items-center space-x-4">
        <div>
            <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-1">Time Range</label>
            <select id="timeRange" class="border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
                <option value="24h">Last 24 Hours</option>
                <option value="7d">Last 7 Days</option>
                <option value="30d">Last 30 Days</option>
                <option value="90d">Last 90 Days</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-stone-700 dark:text-slate-300 mb-1">Group By</label>
            <select id="groupBy" class="border border-stone-300 dark:border-slate-600 rounded-lg px-3 py-2 bg-white dark:bg-slate-700 text-stone-900 dark:text-slate-100">
                <option value="hour">Hour</option>
                <option value="day">Day</option>
                <option value="week">Week</option>
            </select>
        </div>
        <div class="flex-1"></div>
        <button onclick="applyFilters()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg transition-colors">
            Apply Filters
        </button>
    </div>
</div>

<!-- Analytics Grid -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Error Trends Chart -->
    <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 p-6">
        <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100 mb-4">Error Trends</h3>
        <div style="height: 300px;">
            <canvas id="errorTrendsChart"></canvas>
        </div>
    </div>

    <!-- File Distribution -->
    <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 p-6">
        <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100 mb-4">Errors by File</h3>
        <div style="height: 300px;">
            <canvas id="fileDistributionChart"></canvas>
        </div>
    </div>

    <!-- HTTP Methods -->
    <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 p-6">
        <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100 mb-4">Errors by HTTP Method</h3>
        <div style="height: 300px;">
            <canvas id="methodDistributionChart"></canvas>
        </div>
    </div>

    <!-- Top Error Sources -->
    <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 p-6">
        <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100 mb-4">Top Error Sources</h3>
        <div id="topErrorSources" class="space-y-3">
            <!-- Will be populated by JavaScript -->
        </div>
    </div>
</div>

<!-- Performance Metrics -->
<div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-stone-200 dark:border-slate-700 p-6">
    <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100 mb-4">Performance Metrics</h3>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="text-center p-4 bg-stone-50 dark:bg-slate-700 rounded-lg">
            <div class="text-2xl font-bold text-red-600 dark:text-red-400" id="avgErrorsPerHour">-</div>
            <div class="text-sm text-stone-600 dark:text-slate-400">Avg Errors/Hour</div>
        </div>
        <div class="text-center p-4 bg-stone-50 dark:bg-slate-700 rounded-lg">
            <div class="text-2xl font-bold text-amber-600 dark:text-amber-400" id="mostActiveFile">-</div>
            <div class="text-sm text-stone-600 dark:text-slate-400">Most Active File</div>
        </div>
        <div class="text-center p-4 bg-stone-50 dark:bg-slate-700 rounded-lg">
            <div class="text-2xl font-bold text-blue-600 dark:text-blue-400" id="peakErrorTime">-</div>
            <div class="text-sm text-stone-600 dark:text-slate-400">Peak Error Time</div>
        </div>
        <div class="text-center p-4 bg-stone-50 dark:bg-slate-700 rounded-lg">
            <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400" id="errorReduction">-</div>
            <div class="text-sm text-stone-600 dark:text-slate-400">Error Reduction %</div>
        </div>
    </div>
</div>

<script>
let errorTrendsChart, fileDistributionChart, methodDistributionChart;

document.addEventListener('DOMContentLoaded', function() {
    loadAnalytics();
});

async function loadAnalytics() {
    try {
        // Initialize charts
        initializeCharts();

        // Load analytics data
        await Promise.all([
            loadTrendsData(),
            loadFileDistribution(),
            loadMethodDistribution(),
            loadTopErrorSources(),
            loadPerformanceMetrics()
        ]);
    } catch (error) {
        console.error('Failed to load analytics:', error);
        showNotification('Failed to load analytics data', 'error');
    }
}

function initializeCharts() {
    // Error Trends Chart
    const trendsCtx = document.getElementById('errorTrendsChart').getContext('2d');
    errorTrendsChart = new Chart(trendsCtx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [{
                label: 'Errors',
                data: [],
                borderColor: 'rgb(59, 130, 246)',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: document.documentElement.classList.contains('dark') ? '#e2e8f0' : '#374151'
                    }
                }
            },
            scales: {
                x: {
                    ticks: {
                        color: document.documentElement.classList.contains('dark') ? '#94a3b8' : '#6b7280'
                    },
                    grid: {
                        color: document.documentElement.classList.contains('dark') ? '#374151' : '#e5e7eb'
                    }
                },
                y: {
                    ticks: {
                        color: document.documentElement.classList.contains('dark') ? '#94a3b8' : '#6b7280'
                    },
                    grid: {
                        color: document.documentElement.classList.contains('dark') ? '#374151' : '#e5e7eb'
                    }
                }
            }
        }
    });

    // File Distribution Chart
    const fileCtx = document.getElementById('fileDistributionChart').getContext('2d');
    fileDistributionChart = new Chart(fileCtx, {
        type: 'doughnut',
        data: {
            labels: [],
            datasets: [{
                data: [],
                backgroundColor: [
                    '#ef4444', '#f97316', '#eab308', '#22c55e', '#3b82f6',
                    '#8b5cf6', '#ec4899', '#10b981', '#f59e0b', '#6366f1'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: document.documentElement.classList.contains('dark') ? '#e2e8f0' : '#374151',
                        padding: 20
                    }
                }
            }
        }
    });

    // Method Distribution Chart
    const methodCtx = document.getElementById('methodDistributionChart').getContext('2d');
    methodDistributionChart = new Chart(methodCtx, {
        type: 'bar',
        data: {
            labels: [],
            datasets: [{
                label: 'Errors',
                data: [],
                backgroundColor: 'rgba(59, 130, 246, 0.8)',
                borderColor: 'rgb(59, 130, 246)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: document.documentElement.classList.contains('dark') ? '#e2e8f0' : '#374151'
                    }
                }
            },
            scales: {
                x: {
                    ticks: {
                        color: document.documentElement.classList.contains('dark') ? '#94a3b8' : '#6b7280'
                    },
                    grid: {
                        color: document.documentElement.classList.contains('dark') ? '#374151' : '#e5e7eb'
                    }
                },
                y: {
                    ticks: {
                        color: document.documentElement.classList.contains('dark') ? '#94a3b8' : '#6b7280'
                    },
                    grid: {
                        color: document.documentElement.classList.contains('dark') ? '#374151' : '#e5e7eb'
                    }
                }
            }
        }
    });
}

async function loadTrendsData() {
    // Placeholder data - replace with actual API call
    const data = {
        labels: Array.from({length: 24}, (_, i) => `${i}:00`),
        data: Array.from({length: 24}, () => Math.floor(Math.random() * 10))
    };

    errorTrendsChart.data.labels = data.labels;
    errorTrendsChart.data.datasets[0].data = data.data;
    errorTrendsChart.update();
}

async function loadFileDistribution() {
    // Placeholder data - replace with actual API call
    const data = {
        labels: ['Controller.php', 'Model.php', 'Service.php', 'Helper.php', 'Other'],
        data: [30, 25, 20, 15, 10]
    };

    fileDistributionChart.data.labels = data.labels;
    fileDistributionChart.data.datasets[0].data = data.data;
    fileDistributionChart.update();
}

async function loadMethodDistribution() {
    // Placeholder data - replace with actual API call
    const data = {
        labels: ['GET', 'POST', 'PUT', 'DELETE', 'PATCH'],
        data: [45, 30, 15, 8, 2]
    };

    methodDistributionChart.data.labels = data.labels;
    methodDistributionChart.data.datasets[0].data = data.data;
    methodDistributionChart.update();
}

async function loadTopErrorSources() {
    // Placeholder data - replace with actual API call
    const sources = [
        { file: 'app/Http/Controllers/AuthController.php', count: 45, percentage: 35 },
        { file: 'app/Models/User.php', count: 32, percentage: 25 },
        { file: 'app/Services/NotificationService.php', count: 28, percentage: 22 },
        { file: 'app/Http/Middleware/Auth.php', count: 23, percentage: 18 }
    ];

    const container = document.getElementById('topErrorSources');
    container.innerHTML = sources.map(source => `
        <div class="flex items-center justify-between p-3 bg-stone-50 dark:bg-slate-700 rounded-lg">
            <div class="flex-1 min-w-0">
                <div class="text-sm font-medium text-stone-900 dark:text-slate-100 truncate">
                    ${source.file}
                </div>
                <div class="text-xs text-stone-500 dark:text-slate-400">
                    ${source.count} errors
                </div>
            </div>
            <div class="text-right">
                <div class="text-sm font-semibold text-red-600 dark:text-red-400">
                    ${source.percentage}%
                </div>
            </div>
        </div>
    `).join('');
}

async function loadPerformanceMetrics() {
    // Placeholder data - replace with actual API call
    document.getElementById('avgErrorsPerHour').textContent = '3.2';
    document.getElementById('mostActiveFile').textContent = 'Auth.php';
    document.getElementById('peakErrorTime').textContent = '14:00';
    document.getElementById('errorReduction').textContent = '12%';
}

function refreshAnalytics() {
    showNotification('Refreshing analytics...', 'info');
    loadAnalytics();
}

function exportAnalytics() {
    showNotification('Exporting analytics...', 'info');
    // Implement export functionality
}

function applyFilters() {
    const timeRange = document.getElementById('timeRange').value;
    const groupBy = document.getElementById('groupBy').value;

    showNotification('Applying filters...', 'info');
    loadAnalytics();
}

function showNotification(message, type = 'info') {
    // Simple notification system
    console.log(`${type.toUpperCase()}: ${message}`);
}
</script>
@endsection
