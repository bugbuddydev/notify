// Dashboard JavaScript for BugBell Error Monitoring
class ErrorMonitorDashboard {
    constructor() {
        this.token = localStorage.getItem('bugbell_token');
        this.user = localStorage.getItem('bugbell_user');
        this.currentPage = 1;
        this.perPage = 10;
        this.currentFilters = {
            hours: 24,
            search: '',
            file: ''
        };
        this.charts = {};
        this.autoRefreshInterval = null;
        
        this.init();
    }
    
    async init() {
        await this.checkAuth();
        this.setupEventListeners();
        this.loadDashboardData();
        this.setupAutoRefresh();
    }
    
    async checkAuth() {
        if (!this.token) {
            window.location.href = '/bugbell/login';
            return false;
        }
        return true;
    }
    
    setupEventListeners() {
        // Filter controls
        const timeRange = document.getElementById('timeRange');
        const searchInput = document.getElementById('searchInput');
        const fileInput = document.getElementById('fileInput');
        const applyFilters = document.getElementById('applyFilters');
        const clearFilters = document.getElementById('clearFilters');
        
        if (applyFilters) {
            applyFilters.addEventListener('click', () => this.applyFilters());
        }
        
        if (clearFilters) {
            clearFilters.addEventListener('click', () => this.clearFilters());
        }
        
        if (timeRange) {
            timeRange.addEventListener('change', () => this.applyFilters());
        }
        
        // Modal controls
        const closeModal = document.getElementById('closeModal');
        const errorModal = document.getElementById('errorModal');
        
        if (closeModal) {
            closeModal.addEventListener('click', () => this.closeModal());
        }
        
        if (errorModal) {
            errorModal.addEventListener('click', (e) => {
                if (e.target === errorModal) {
                    this.closeModal();
                }
            });
        }
        
        // Pagination
        const prevPage = document.getElementById('prevPage');
        const nextPage = document.getElementById('nextPage');
        
        if (prevPage) {
            prevPage.addEventListener('click', () => this.previousPage());
        }
        
        if (nextPage) {
            nextPage.addEventListener('click', () => this.nextPage());
        }
    }
    
    async loadDashboardData() {
        try {
            const response = await fetch('/api/error-logs/stats', {
                headers: {
                    'Authorization': `Bearer ${this.token}`,
                    'Content-Type': 'application/json'
                }
            });
            
            if (response.ok) {
                const data = await response.json();
                this.updateDashboardStats(data);
                this.loadRecentErrors();
            } else if (response.status === 401) {
                this.logout();
            }
        } catch (error) {
            console.error('Failed to load dashboard data:', error);
            this.showError('Failed to load dashboard data');
        }
    }
    
    async loadRecentErrors() {
        try {
            const params = new URLSearchParams({
                hours: this.currentFilters.hours,
                search: this.currentFilters.search,
                file: this.currentFilters.file,
                page: this.currentPage,
                per_page: this.perPage
            });
            
            const response = await fetch(`/api/error-logs/recent?${params}`, {
                headers: {
                    'Authorization': `Bearer ${this.token}`,
                    'Content-Type': 'application/json'
                }
            });
            
            if (response.ok) {
                const data = await response.json();
                this.updateErrorsTable(data.errors);
                this.updatePagination(data.pagination);
            } else if (response.status === 401) {
                this.logout();
            }
        } catch (error) {
            console.error('Failed to load recent errors:', error);
            this.showError('Failed to load recent errors');
        }
    }
    
    updateDashboardStats(stats) {
        // Update total errors
        const totalErrors = document.getElementById('totalErrors');
        if (totalErrors) {
            totalErrors.textContent = stats.total_errors || 0;
        }
        
        // Update error rate
        const errorRate = document.getElementById('errorRate');
        if (errorRate) {
            errorRate.textContent = `${stats.error_rate || 0} errors/hour`;
        }
        
        // Update top errors
        const topErrors = document.getElementById('topErrors');
        if (topErrors && stats.top_errors) {
            topErrors.innerHTML = stats.top_errors.map(error => `
                <div class="flex justify-between items-center py-2">
                    <span class="text-sm truncate">${error.message}</span>
                    <span class="text-sm font-medium">${error.count}</span>
                </div>
            `).join('');
        }
    }
    
    updateErrorsTable(errors) {
        const tbody = document.getElementById('errorsTableBody');
        if (!tbody) return;
        
        if (errors.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="4" class="px-6 py-4 text-center text-stone-500 dark:text-slate-400">
                        No errors found
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = errors.map(error => `
            <tr class="hover:bg-stone-200 dark:hover:bg-slate-700 cursor-pointer" onclick="dashboard.showErrorDetails('${error.id}')">
                <td class="px-6 py-4">
                    <div class="text-sm font-medium text-stone-900 dark:text-slate-100 truncate max-w-xs">
                        ${error.message}
                    </div>
                </td>
                <td class="px-6 py-4">
                    <div class="text-sm text-stone-500 dark:text-slate-400 truncate max-w-xs">
                        ${error.file}:${error.line}
                    </div>
                </td>
                <td class="px-6 py-4">
                    <div class="text-sm text-stone-500 dark:text-slate-400">
                        ${this.formatDateTime(error.occurred_at)}
                    </div>
                </td>
                <td class="px-6 py-4 text-right">
                    <button class="text-primary-600 hover:text-primary-900 text-sm font-medium">
                        View Details
                    </button>
                </td>
            </tr>
        `).join('');
    }
    
    updatePagination(pagination) {
        const prevPage = document.getElementById('prevPage');
        const nextPage = document.getElementById('nextPage');
        const showingStart = document.getElementById('showingStart');
        const showingEnd = document.getElementById('showingEnd');
        const totalCount = document.getElementById('totalCount');
        
        if (prevPage) {
            prevPage.disabled = !pagination.has_previous;
            prevPage.classList.toggle('hidden', !pagination.has_previous);
        }
        
        if (nextPage) {
            nextPage.disabled = !pagination.has_next;
            nextPage.classList.toggle('hidden', !pagination.has_next);
        }
        
        if (showingStart) showingStart.textContent = pagination.start_index || 0;
        if (showingEnd) showingEnd.textContent = pagination.end_index || 0;
        if (totalCount) totalCount.textContent = pagination.total_count || 0;
    }
    
    async showErrorDetails(errorId) {
        try {
            const response = await fetch(`/api/error-logs/error/${errorId}`, {
                headers: {
                    'Authorization': `Bearer ${this.token}`,
                    'Content-Type': 'application/json'
                }
            });
            
            if (response.ok) {
                const error = await response.json();
                this.displayErrorDetails(error);
            } else if (response.status === 401) {
                this.logout();
            }
        } catch (error) {
            console.error('Failed to load error details:', error);
            this.showError('Failed to load error details');
        }
    }
    
    displayErrorDetails(error) {
        const errorDetails = document.getElementById('errorDetails');
        if (!errorDetails) return;
        
        errorDetails.innerHTML = `
            <div class="space-y-4">
                <div>
                    <h4 class="font-semibold text-stone-900 dark:text-slate-100">Error Message</h4>
                    <p class="mt-1 text-sm text-stone-600 dark:text-slate-400">${error.message}</p>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <h4 class="font-semibold text-stone-900 dark:text-slate-100">File</h4>
                        <p class="mt-1 text-sm text-stone-600 dark:text-slate-400">${error.file}</p>
                    </div>
                    <div>
                        <h4 class="font-semibold text-stone-900 dark:text-slate-100">Line</h4>
                        <p class="mt-1 text-sm text-stone-600 dark:text-slate-400">${error.line}</p>
                    </div>
                </div>
                
                <div>
                    <h4 class="font-semibold text-stone-900 dark:text-slate-100">Stack Trace</h4>
                    <pre class="mt-1 text-xs bg-stone-200 dark:bg-slate-700 p-3 rounded overflow-x-auto">${error.trace}</pre>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <h4 class="font-semibold text-stone-900 dark:text-slate-100">Request URI</h4>
                        <p class="mt-1 text-sm text-stone-600 dark:text-slate-400">${error.request_uri || 'N/A'}</p>
                    </div>
                    <div>
                        <h4 class="font-semibold text-stone-900 dark:text-slate-100">Method</h4>
                        <p class="mt-1 text-sm text-stone-600 dark:text-slate-400">${error.request_method || 'N/A'}</p>
                    </div>
                </div>
                
                <div>
                    <h4 class="font-semibold text-stone-900 dark:text-slate-100">Occurred At</h4>
                    <p class="mt-1 text-sm text-stone-600 dark:text-slate-400">${this.formatDateTime(error.occurred_at)}</p>
                </div>
            </div>
        `;
        
        this.showModal();
    }
    
    applyFilters() {
        const timeRange = document.getElementById('timeRange');
        const searchInput = document.getElementById('searchInput');
        const fileInput = document.getElementById('fileInput');
        
        this.currentFilters = {
            hours: parseInt(timeRange?.value || 24),
            search: searchInput?.value || '',
            file: fileInput?.value || ''
        };
        
        this.currentPage = 1;
        this.loadRecentErrors();
    }
    
    clearFilters() {
        const timeRange = document.getElementById('timeRange');
        const searchInput = document.getElementById('searchInput');
        const fileInput = document.getElementById('fileInput');
        
        if (timeRange) timeRange.value = '24';
        if (searchInput) searchInput.value = '';
        if (fileInput) fileInput.value = '';
        
        this.currentFilters = {
            hours: 24,
            search: '',
            file: ''
        };
        
        this.currentPage = 1;
        this.loadRecentErrors();
    }
    
    previousPage() {
        if (this.currentPage > 1) {
            this.currentPage--;
            this.loadRecentErrors();
        }
    }
    
    nextPage() {
        this.currentPage++;
        this.loadRecentErrors();
    }
    
    showModal() {
        const modal = document.getElementById('errorModal');
        if (modal) {
            modal.classList.remove('hidden');
        }
    }
    
    closeModal() {
        const modal = document.getElementById('errorModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    }
    
    setupAutoRefresh() {
        // Auto-refresh every 30 seconds
        this.autoRefreshInterval = setInterval(() => {
            this.loadDashboardData();
        }, 30000);
    }
    
    formatDateTime(dateString) {
        const date = new Date(dateString);
        return date.toLocaleString();
    }
    
    showError(message) {
        // Simple error display - could be enhanced with toast notifications
        console.error(message);
        const errorDiv = document.createElement('div');
        errorDiv.className = 'fixed top-4 right-4 bg-red-500 text-white px-4 py-2 rounded z-50';
        errorDiv.textContent = message;
        document.body.appendChild(errorDiv);
        
        setTimeout(() => {
            errorDiv.remove();
        }, 5000);
    }
    
    logout() {
        localStorage.removeItem('bugbell_token');
        localStorage.removeItem('bugbell_user');
        window.location.href = '/bugbell/login';
    }
}

// Initialize dashboard when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.dashboard = new ErrorMonitorDashboard();
});

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (window.dashboard && window.dashboard.autoRefreshInterval) {
        clearInterval(window.dashboard.autoRefreshInterval);
    }
});