@extends('slack-notifier::layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-stone-900 dark:text-slate-100">All Errors</h1>
            <p class="text-stone-600 dark:text-slate-400 mt-1">
                View and manage all error logs with advanced filtering
            </p>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="clearAllLogs()" class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition-colors">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                </svg>
                Clear All Logs
            </button>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="bg-stone-100 dark:bg-slate-800 rounded-lg p-6">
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
                    Clear Filters
                </button>
            </div>
        </div>
    </div>

    <!-- Errors Table -->
    <div class="bg-stone-100 dark:bg-slate-800 rounded-lg shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200 dark:divide-slate-700">
                <thead class="bg-stone-200 dark:bg-slate-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 dark:text-slate-400 uppercase tracking-wider">Error</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 dark:text-slate-400 uppercase tracking-wider">File</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 dark:text-slate-400 uppercase tracking-wider">Time</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 dark:text-slate-400 uppercase tracking-wider sticky right-0 bg-stone-200 dark:bg-slate-700">Actions</th>
                    </tr>
                </thead>
                <tbody id="errorsTableBody" class="bg-stone-100 dark:bg-slate-800 divide-y divide-stone-200 dark:divide-slate-700">
                    <!-- Errors will be populated by JavaScript -->
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-stone-500 dark:text-slate-400">
                            <div class="flex flex-col items-center">
                                <svg class="w-12 h-12 text-stone-400 dark:text-slate-500 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                <p class="text-lg font-medium">No errors found</p>
                                <p class="text-sm">Your application is running smoothly!</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <div class="flex items-center justify-between bg-stone-100 dark:bg-slate-800 px-6 py-3 rounded-lg">
        <div class="text-sm text-stone-700 dark:text-slate-300">
            Showing <span id="currentRange">0 to 0</span> of <span id="totalErrors">0</span> errors
        </div>
        <div class="flex space-x-2">
            <button id="prevPage" class="px-3 py-1 text-sm bg-stone-200 dark:bg-slate-700 text-stone-700 dark:text-slate-300 rounded hover:bg-stone-300 dark:hover:bg-slate-600 transition-colors" disabled>
                Previous
            </button>
            <span id="pageInfo" class="px-3 py-1 text-sm text-stone-600 dark:text-slate-400">
                Page 1 of 1
            </span>
            <button id="nextPage" class="px-3 py-1 text-sm bg-stone-200 dark:bg-slate-700 text-stone-700 dark:text-slate-300 rounded hover:bg-stone-300 dark:hover:bg-slate-600 transition-colors" disabled>
                Next
            </button>
        </div>
    </div>
</div>

<!-- Error Detail Modal -->
<div id="errorDetailModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-stone-100 dark:bg-slate-800 rounded-lg shadow-xl w-full max-w-4xl mx-4 max-h-[90vh] overflow-hidden">
        <div class="flex items-center justify-between p-6 border-b border-stone-200 dark:border-slate-700">
            <h3 class="text-lg font-semibold text-stone-900 dark:text-slate-100">Error Details</h3>
            <button onclick="closeErrorModal()" class="text-stone-500 dark:text-slate-400 hover:text-stone-700 dark:hover:text-slate-200">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        <div class="p-6 overflow-y-auto max-h-[70vh]">
            <div id="errorDetailContent">
                <!-- Error details will be populated here -->
            </div>
        </div>
    </div>
</div>

<script>
let currentPage = 1;
let totalPages = 1;
let errors = [];

document.addEventListener('DOMContentLoaded', function() {
    loadErrors();
    setupEventListeners();
});

function setupEventListeners() {
    document.getElementById('applyFilters').addEventListener('click', loadErrors);
    document.getElementById('clearFilters').addEventListener('click', clearFilters);
    document.getElementById('prevPage').addEventListener('click', () => changePage(currentPage - 1));
    document.getElementById('nextPage').addEventListener('click', () => changePage(currentPage + 1));
}

async function loadErrors() {
    try {
        const token = localStorage.getItem('error_monitor_token');
        if (!token) {
            window.location.href = '/bugbell/login';
            return;
        }

        const timeRange = document.getElementById('timeRange').value;
        const search = document.getElementById('searchInput').value;
        const file = document.getElementById('fileInput').value;

        const params = new URLSearchParams({
            page: currentPage,
            hours: timeRange,
            limit: 25
        });

        if (search) params.append('search', search);
        if (file) params.append('file', file);

        const response = await fetch(`/api/error-logs/paginated?${params}`, {
            headers: {
                'Authorization': `Bearer ${token}`,
                'Content-Type': 'application/json'
            }
        });

        if (response.status === 401) {
            window.location.href = '/bugbell/login';
            return;
        }

        const data = await response.json();

        if (data.success) {
            errors = data.data || [];
            totalPages = Math.ceil((data.total || 0) / 25);
            updateErrorsTable();
            updatePagination(data);
        }
    } catch (error) {
        console.error('Error loading errors:', error);
    }
}

function updateErrorsTable() {
    const tbody = document.getElementById('errorsTableBody');

    if (errors.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="4" class="px-6 py-12 text-center text-stone-500 dark:text-slate-400">
                    <div class="flex flex-col items-center">
                        <svg class="w-12 h-12 text-stone-400 dark:text-slate-500 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <p class="text-lg font-medium">No errors found</p>
                        <p class="text-sm">Your application is running smoothly!</p>
                    </div>
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = errors.map(error => `
        <tr class="hover:bg-stone-50 dark:hover:bg-slate-700">
            <td class="px-6 py-4">
                <div class="max-w-xs">
                    <p class="text-sm font-medium text-stone-900 dark:text-slate-100 truncate">${error.message || 'No message'}</p>
                    <p class="text-xs text-stone-500 dark:text-slate-400">Code: ${error.code || 'N/A'}</p>
                </div>
            </td>
            <td class="px-6 py-4">
                <span class="text-sm text-stone-600 dark:text-slate-400">${error.file || 'Unknown'}</span>
                ${error.line ? `<span class="text-xs text-stone-500 dark:text-slate-500">:${error.line}</span>` : ''}
            </td>
            <td class="px-6 py-4 text-sm text-stone-600 dark:text-slate-400">
                ${formatDate(error.occurred_at || error.created_at)}
            </td>
            <td class="px-6 py-4 sticky right-0 bg-stone-100 dark:bg-slate-800">
                <button onclick="showErrorDetails('${error.id}')" class="text-primary-600 hover:text-primary-900 text-sm font-medium">
                    Details
                </button>
            </td>
        </tr>
    `).join('');
}

function updatePagination(data) {
    const total = data.total || 0;
    const from = ((currentPage - 1) * 25) + 1;
    const to = Math.min(currentPage * 25, total);

    document.getElementById('currentRange').textContent = total > 0 ? `${from} to ${to}` : '0 to 0';
    document.getElementById('totalErrors').textContent = total;
    document.getElementById('pageInfo').textContent = `Page ${currentPage} of ${totalPages}`;

    document.getElementById('prevPage').disabled = currentPage === 1;
    document.getElementById('nextPage').disabled = currentPage === totalPages;
}

function changePage(page) {
    if (page >= 1 && page <= totalPages) {
        currentPage = page;
        loadErrors();
    }
}

function clearFilters() {
    document.getElementById('timeRange').value = '24';
    document.getElementById('searchInput').value = '';
    document.getElementById('fileInput').value = '';
    currentPage = 1;
    loadErrors();
}

function showErrorDetails(errorId) {
    const error = errors.find(e => e.id === errorId);
    if (!error) return;

    const content = `
        <div class="space-y-4">
            <div>
                <h4 class="text-l font-medium text-stone-700 dark:text-slate-300">Message</h4>
                <p class="mt-1 text-l text-stone-900 bg-stone-300 rounded dark:text-slate-100">${error.message || 'No message'}</p>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <h4 class="text-sm font-medium text-stone-700 dark:text-slate-300">File</h4>
                    <p class="mt-1 text-sm text-stone-900 bg-stone-300 roundeddark:text-slate-100">${error.file || 'Unknown'}</p>
                </div>
                <div>
                    <h4 class="text-sm font-medium text-stone-700 dark:text-slate-300">Line</h4>
                    <p class="mt-1 text-sm text-stone-900 bg-stone-300 roundeddark:text-slate-100">${error.line || 'N/A'}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <h4 class="text-sm font-medium text-stone-700 dark:text-slate-300">Code</h4>
                    <p class="mt-1 text-sm text-stone-900 bg-stone-300 roundeddark:text-slate-100">${error.code || 'N/A'}</p>
                </div>
                <div>
                    <h4 class="text-sm font-medium text-stone-700 dark:text-slate-300">Time</h4>
                    <p class="mt-1 text-sm text-stone-900 bg-stone-300 roundeddark:text-slate-100">${formatDate(error.occurred_at || error.created_at)}</p>
                </div>
            </div>

             ${error.request_uri ? `
                <div>
                    <h4 class="text-sm font-medium text-stone-700 dark:text-slate-300">Request URI</h4>
                    <p class="mt-1 text-sm text-stone-900 bg-stone-300 rounded dark:text-slate-100">${error.request_uri || 'GET'} ${error.request_uri}</p>
                </div>
            ` : ''}
                 ${error.request_data ? `
                <div>
                    <h4 class="text-sm font-medium text-stone-700">Request</h4>
                    <div class="mt-1 text-sm text-stone-900 overflow-x-auto bg-stone-300 rounded p-2">
                        ${
                            (() => {
                                let data = error.request_data;
                                try {
                                    // Try to parse as JSON
                                    const obj = typeof data === 'string' ? JSON.parse(data) : data;
                                    if (obj && typeof obj === 'object' && !Array.isArray(obj)) {
                                        // Print as key-value table
                                        return `<table class="min-w-full text-xs"><tbody>` +
                                            Object.entries(obj).map(([key, value]) =>
                                                `<tr>
                                                    <td class="pr-2 font-semibold text-stone-700 dark:text-slate-300 align-top">${key}</td>
                                                    <td class="text-stone-900 dark:text-slate-100 break-all">${typeof value === 'object' ? `<pre>${JSON.stringify(value, null, 2)}</pre>` : String(value)}</td>
                                                </tr>`
                                            ).join('') +
                                            `</tbody></table>`;
                                    }
                                } catch (e) {
                                    // Not JSON, fall back to pre
                                }
                                // Fallback: print as pre
                                return `<pre class="whitespace-pre-wrap break-all">${data}</pre>`;
                            })()
                        }
                    </div>
                </div>
            ` : ''}
            </div>

        </div>

        </div>

            ${error.trace ? `
                <br>
                <div>
                    <h4 class="text-sm font-medium text-stone-700 dark:text-slate-300">Stack Trace</h4>
                    <pre class="mt-1 text-xs bg-stone-200 dark:bg-slate-900 p-3 rounded overflow-x-auto text-stone-800 dark:text-slate-200">${error.trace}</pre>
                </div>
            ` : ''}
    `;

    document.getElementById('errorDetailContent').innerHTML = content;
    document.getElementById('errorDetailModal').classList.remove('hidden');
    document.getElementById('errorDetailModal').classList.add('flex');
}

function closeErrorModal() {
    document.getElementById('errorDetailModal').classList.add('hidden');
    document.getElementById('errorDetailModal').classList.remove('flex');
}

async function clearAllLogs() {
    if (!confirm('Are you sure you want to clear all error logs? This action cannot be undone.')) {
        return;
    }

    try {
        const token = localStorage.getItem('error_monitor_token');
        const response = await fetch('/api/error-logs/clear-all-logs', {
            method: 'DELETE',
            headers: {
                'Authorization': `Bearer ${token}`,
                'Content-Type': 'application/json'
            }
        });

        const data = await response.json();

        if (data.success) {
            alert('All logs cleared successfully!');
            loadErrors();
        } else {
            alert('Failed to clear logs: ' + (data.message || 'Unknown error'));
        }
    } catch (error) {
        console.error('Error clearing logs:', error);
        alert('Failed to clear logs. Please try again.');
    }
}

function formatDate(dateString) {
    if (!dateString) return 'Unknown';

    try {
        const date = new Date(dateString);
        return date.toLocaleString();
    } catch (error) {
        return dateString;
    }
}

// Close modal when clicking outside
document.getElementById('errorDetailModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeErrorModal();
    }
});
</script>
@endsection
