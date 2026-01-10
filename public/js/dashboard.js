// Dashboard JavaScript for API-based error monitoring
class ErrorMonitorDashboard {
    constructor() {
        this.token = localStorage.getItem('error_monitor_token');
        this.user = localStorage.getItem('error_monitor_user');
        this.currentFilters = {
            hours: 24,
            severity: '',
            search: '',
            file: ''
        };
        this.charts = {};
        
        this.init();
    }
    
    init() {
        this.checkAuth();
        this.setupEventListeners();
        this.setupTheme();
        this.loadDashboard();
        this.startAutoRefresh();
    }
    
    checkAuth() {
        if (!this.token) {
            window.location.href = '/error-monitor/login';
            return;
        }
        
        // Validate token
        this.validateToken().catch(() => {
            localStorage.removeItem('error_monitor_token');
            localStorage.removeItem('error_monitor_user');
            window.location.href = '/error-monitor/login';
        });
    }
    
    setupEventListeners() {
        // Theme toggle
        document.getElementById('themeToggle').addEventListener('click', () => {
            this.toggleTheme();
        });
        
        // User menu
        document.getElementById('userMenuButton').addEventListener('click', () => {
            document.getElementById('userMenu').classList.toggle('hidden');
        });
        
        // Logout
        document.getElementById('logoutButton').addEventListener('click', () => {
            this.logout();
        });
        
        // Filters
        document.getElementById('applyFilters').addEventListener('click', () => {
            this.applyFilters();
        });
        
        document.getElementById('clearFilters').addEventListener('click', () => {
            this.clearFilters();
        });
        
        // Close modal when clicking outside
        document.getElementById('errorModal').addEventListener('click', (e) => {
            if (e.target.id === 'errorModal') {
                this.closeModal();
            }
        });
        
        document.getElementById('closeModal').addEventListener('click', () => {
            this.closeModal();
        });
        
        // Close user menu when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#userMenuButton')) {
                document.getElementById('userMenu').classList.add('hidden');
            }
        });
    }
    
    setupTheme() {
        const currentTheme = localStorage.getItem('theme') || 'dark';
        document.documentElement.classList.toggle('dark', currentTheme === 'dark');
        this.updateThemeUI();
        
        // Set user name
        document.getElementById('userName').textContent = this.user || 'User';
    }
    
    updateThemeUI() {
        const isDark = document.documentElement.classList.contains('dark');
        document.getElementById('sunIcon').classList.toggle('hidden', isDark);
        document.getElementById('moonIcon').classList.toggle('hidden', !isDark);
        document.getElementById('themeText').textContent = isDark ? 'Light Mode' : 'Dark Mode';
    }
    
    toggleTheme() {
        document.documentElement.classList.toggle('dark');
        const isDark = document.documentElement.classList.contains('dark');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        this.updateThemeUI();
        
        // Update charts for new theme
        this.updateChartsTheme();
    }
    
    updateChartsTheme() {
        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#f3f4f6' : '#374151';
        
        Object.values(this.charts).forEach(chart => {
            if (chart && chart.options) {
                chart.options.scales.x.ticks.color = textColor;
                chart.options.scales.y.ticks.color = textColor;
                chart.options.plugins.legend.labels.color = textColor;
                chart.update();
            }
        });
    }
    
    async loadDashboard() {
        try {
            this.showLoading(true);
            
            const [stats, errors, hourlyStats, topErrors] = await Promise.all([
                this.fetchStats(),
                this.fetchErrors(),
                this.fetchHourlyStats(),
                this.fetchTopErrors()
            ]);
            
            this.updateStats(stats);
            this.updateErrorsTable(errors);
            this.updateCharts(hourlyStats, topErrors);
            
        } catch (error) {
            console.error('Error loading dashboard:', error);
            this.showError('Failed to load dashboard data');
        } finally {
            this.showLoading(false);
        }
    }
    
    async fetchStats() {
        const params = new URLSearchParams();
        if (this.currentFilters.hours) {
            params.append('hours', this.currentFilters.hours);
        }
        
        const queryString = params.toString();
        const endpoint = queryString ? `/stats?${queryString}` : '/stats';
        
        const response = await this.apiCall(endpoint);
        return response.data;
    }
    
    async fetchErrors() {
        const params = new URLSearchParams();
        
        if (this.currentFilters.hours) {
            params.append('hours', this.currentFilters.hours);
        }
        if (this.currentFilters.severity) {
            params.append('severity', this.currentFilters.severity);
        }
        if (this.currentFilters.search) {
            params.append('search', this.currentFilters.search);
        }
        if (this.currentFilters.file) {
            params.append('file', this.currentFilters.file);
        }
        
        const queryString = params.toString();
        const endpoint = queryString ? `/recent?${queryString}` : '/recent';
        
        const response = await this.apiCall(endpoint);
        return response.data;
    }
    
    async fetchHourlyStats() {
        try {
            const params = new URLSearchParams();
            if (this.currentFilters.hours) {
                params.append('hours', this.currentFilters.hours);
            }
            
            const queryString = params.toString();
            const endpoint = queryString ? `/stats/hourly?${queryString}` : '/stats/hourly';
            
            const response = await this.apiCall(endpoint);
            return response.data || [];
        } catch (error) {
            console.warn('Failed to fetch hourly stats:', error);
            return []; // Return empty array on error
        }
    }
    
    async fetchTopErrors() {
        const params = new URLSearchParams();
        if (this.currentFilters.hours) {
            params.append('hours', this.currentFilters.hours);
        }
        
        const queryString = params.toString();
        const endpoint = queryString ? `/stats/top-errors?${queryString}` : '/stats/top-errors';
        
        const response = await this.apiCall(endpoint);
        return response.data;
    }
    
    async searchErrors(query) {
        const response = await this.apiCall(`/search?q=${encodeURIComponent(query)}`);
        return response.data;
    }
    
    async apiCall(endpoint, options = {}) {
        const url = `/api/error-logs${endpoint}`;
        const config = {
            method: 'GET',
            headers: {
                'Authorization': `Bearer ${this.token}`,
                'Content-Type': 'application/json',
                ...options.headers
            },
            ...options
        };
        
        const response = await fetch(url, config);
        
        if (response.status === 401) {
            throw new Error('Unauthorized');
        }
        
        if (!response.ok) {
            throw new Error(`API call failed: ${response.status}`);
        }
        
        return await response.json();
    }
    
    updateStats(stats) {
        document.getElementById('totalErrors').textContent = stats.total_errors || 0;
        document.getElementById('uniqueErrors').textContent = stats.unique_errors || 0;
        document.getElementById('errorRate').textContent = `${(stats.error_rate || 0).toFixed(2)}/hr`;
        document.getElementById('lastError').textContent = stats.last_error ? 
            new Date(stats.last_error).toLocaleString() : 'Never';
    }
    
    updateErrorsTable(errors) {
        const tbody = document.getElementById('errorsTableBody');
        tbody.innerHTML = '';
        
        if (!errors || errors.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">
                        No errors found
                    </td>
                </tr>
            `;
            return;
        }
        
        errors.forEach(error => {
            const row = document.createElement('tr');
            row.className = 'hover:bg-gray-50 dark:hover:bg-gray-700';
            
            const severityColor = this.getSeverityColor(error.severity || 'error');
            
            row.innerHTML = `
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm font-medium text-gray-900 dark:text-white">
                        ${this.truncateText(error.message || 'Unknown error', 50)}
                    </div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        ${error.code || 'N/A'}
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full ${severityColor}">
                        ${error.severity || 'error'}
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                    ${error.file ? this.truncateText(error.file, 30) : 'N/A'}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                    ${new Date(error.occurred_at).toLocaleString()}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <button 
                        onclick="dashboard.showErrorDetails('${error.id}')"
                        class="text-primary-600 hover:text-primary-900 dark:text-primary-400 dark:hover:text-primary-300"
                    >
                        View Details
                    </button>
                </td>
            `;
            
            tbody.appendChild(row);
        });
    }
    
    updateCharts(hourlyStats, topErrors) {
        this.updateTimelineChart(hourlyStats);
        this.updateSeverityChart(topErrors);
    }
    
    updateTimelineChart(data) {
        const ctx = document.getElementById('timelineChart').getContext('2d');
        
        if (this.charts.timeline) {
            this.charts.timeline.destroy();
        }
        
        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#f3f4f6' : '#374151';
        
        this.charts.timeline = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.map(item => item.hour),
                datasets: [{
                    label: 'Errors',
                    data: data.map(item => item.count),
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: {
                            color: textColor
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            color: textColor
                        },
                        grid: {
                            color: isDark ? '#374151' : '#e5e7eb'
                        }
                    },
                    y: {
                        ticks: {
                            color: textColor
                        },
                        grid: {
                            color: isDark ? '#374151' : '#e5e7eb'
                        }
                    }
                }
            }
        });
    }
    
    updateSeverityChart(data) {
        const ctx = document.getElementById('severityChart').getContext('2d');
        
        if (this.charts.severity) {
            this.charts.severity.destroy();
        }
        
        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#f3f4f6' : '#374151';
        
        const severityData = {
            critical: 0,
            error: 0,
            warning: 0,
            info: 0
        };
        
        data.forEach(item => {
            const severity = item.severity || 'error';
            severityData[severity] = (severityData[severity] || 0) + item.count;
        });
        
        this.charts.severity = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Critical', 'Error', 'Warning', 'Info'],
                datasets: [{
                    data: [
                        severityData.critical,
                        severityData.error,
                        severityData.warning,
                        severityData.info
                    ],
                    backgroundColor: [
                        '#ef4444',
                        '#f97316',
                        '#eab308',
                        '#3b82f6'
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
                            color: textColor
                        }
                    }
                }
            }
        });
    }
    
    async showErrorDetails(errorId) {
        try {
            const response = await this.apiCall(`/error/${errorId}`);
            const error = response.data;
            
            const modalContent = document.getElementById('errorModalContent');
            modalContent.innerHTML = `
                <div class="space-y-4">
                    <div>
                        <h4 class="font-medium text-gray-900 dark:text-white">Error Message</h4>
                        <p class="text-sm text-gray-700 dark:text-gray-300 mt-1">${error.message || 'No message'}</p>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <h4 class="font-medium text-gray-900 dark:text-white">Severity</h4>
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full ${this.getSeverityColor(error.severity)}">
                                ${error.severity || 'error'}
                            </span>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-900 dark:text-white">Error Code</h4>
                            <p class="text-sm text-gray-700 dark:text-gray-300">${error.code || 'N/A'}</p>
                        </div>
                    </div>
                    
                    <div>
                        <h4 class="font-medium text-gray-900 dark:text-white">File & Line</h4>
                        <p class="text-sm text-gray-700 dark:text-gray-300">${error.file || 'N/A'}:${error.line || 'N/A'}</p>
                    </div>
                    
                    <div>
                        <h4 class="font-medium text-gray-900 dark:text-white">Stack Trace</h4>
                        <pre class="text-xs text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 p-3 rounded mt-1 overflow-x-auto">${error.trace || 'No stack trace available'}</pre>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <h4 class="font-medium text-gray-900 dark:text-white">IP Address</h4>
                            <p class="text-sm text-gray-700 dark:text-gray-300">${error.ip_address || 'N/A'}</p>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-900 dark:text-white">User Agent</h4>
                            <p class="text-sm text-gray-700 dark:text-gray-300">${this.truncateText(error.user_agent || 'N/A', 50)}</p>
                        </div>
                    </div>
                    
                    <div>
                        <h4 class="font-medium text-gray-900 dark:text-white">Occurred At</h4>
                        <p class="text-sm text-gray-700 dark:text-gray-300">${new Date(error.occurred_at).toLocaleString()}</p>
                    </div>
                </div>
            `;
            
            document.getElementById('errorModal').classList.remove('hidden');
            
        } catch (error) {
            console.error('Error fetching error details:', error);
            this.showError('Failed to load error details');
        }
    }
    
    closeModal() {
        document.getElementById('errorModal').classList.add('hidden');
    }
    
    applyFilters() {
        this.currentFilters = {
            hours: parseInt(document.getElementById('timeRange').value),
            severity: document.getElementById('severityFilter').value,
            search: document.getElementById('searchFilter').value,
            file: document.getElementById('fileFilter').value
        };
        
        this.loadDashboard();
    }
    
    clearFilters() {
        document.getElementById('timeRange').value = '24';
        document.getElementById('severityFilter').value = '';
        document.getElementById('searchFilter').value = '';
        document.getElementById('fileFilter').value = '';
        
        this.currentFilters = {
            hours: 24,
            severity: '',
            search: '',
            file: ''
        };
        
        this.loadDashboard();
    }
    
    async validateToken() {
        return await this.apiCall('/auth/validate');
    }
    
    async logout() {
        try {
            await this.apiCall('/auth/logout', { method: 'POST' });
        } catch (error) {
            console.error('Logout error:', error);
        } finally {
            localStorage.removeItem('error_monitor_token');
            localStorage.removeItem('error_monitor_user');
            window.location.href = '/error-monitor/login';
        }
    }
    
    showLoading(show) {
        const indicator = document.getElementById('loadingIndicator');
        const table = document.getElementById('errorsTableBody');
        
        if (show) {
            indicator.classList.remove('hidden');
            table.classList.add('loading');
        } else {
            indicator.classList.add('hidden');
            table.classList.remove('loading');
        }
    }
    
    showError(message) {
        // You can implement a toast notification here
        console.error(message);
        alert(message);
    }
    
    getSeverityColor(severity) {
        const colors = {
            critical: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
            error: 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200',
            warning: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
            info: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200'
        };
        return colors[severity] || colors.error;
    }
    
    truncateText(text, maxLength) {
        if (text.length <= maxLength) return text;
        return text.substring(0, maxLength) + '...';
    }
    
    startAutoRefresh() {
        // Refresh dashboard every 30 seconds
        setInterval(() => {
            this.loadDashboard();
        }, 30000);
    }
}

// Initialize dashboard when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.dashboard = new ErrorMonitorDashboard();
}); 