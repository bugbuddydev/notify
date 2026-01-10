<?php

namespace Ade\BugBell;

use Ade\BugBell\Services\ErrorLogService;
use Throwable;

/**
 * @deprecated Use ErrorLogService instead. This class is kept for backward compatibility.
 * All methods delegate to ErrorLogService.
 */
class ErrorLogger
{
    protected $service;

    public function __construct(?ErrorLogService $service = null)
    {
        $this->service = $service ?? app(ErrorLogService::class);
    }

    /**
     * Log an error to the configured storage
     */
    public function logError(Throwable $exception, array $context = [])
    {
        $this->service->logError($exception, $context);
    }

    /**
     * Get recent errors with advanced filtering
     */
    public function getRecentErrors($hours = 24, $limit = 50, $search = null, $file = null)
    {
        return $this->service->getRecentErrors($hours, $limit, $search, $file);
    }

    /**
     * Get error count by message for the last 24 hours
     */
    public function getErrorCounts($hours = 24)
    {
        return $this->service->getErrorCounts($hours);
    }

    /**
     * Get error by ID
     */
    public function getErrorById($id)
    {
        return $this->service->getErrorById($id);
    }

    /**
     * Clear old error logs
     */
    public function clearOldLogs($days = 7)
    {
        return $this->service->clearOldLogs($days);
    }

    /**
     * Get paginated error logs
     */
    public function getPaginatedErrors($page = 1, $perPage = 20, $hours = 24, $search = '')
    {
        return $this->service->getPaginatedErrors($page, $perPage, $hours, $search);
    }

    /**
     * Search errors by message, file, or line number
     */
    public function searchErrors($query, $limit = 20)
    {
        return $this->service->searchErrors($query, $limit);
    }

    /**
     * Get error count for a specific time range
     */
    public function getErrorCount($hours = 24)
    {
        return $this->service->getErrorCount($hours);
    }

    /**
     * Get top errors by frequency
     */
    public function getTopErrors($hours = 24, $limit = 5)
    {
        return $this->service->getTopErrors($hours, $limit);
    }

    /**
     * Get the last error that occurred
     */
    public function getLastError()
    {
        return $this->service->getLastError();
    }

    /**
     * Calculate error rate per hour
     */
    public function getErrorRate($hours = 24)
    {
        return $this->service->getErrorRate($hours);
    }

    /**
     * Get trends data for analytics
     */
    public function getTrendsData($hours = 24)
    {
        return $this->service->getTrendsData($hours);
    }

    /**
     * Get file distribution for analytics
     */
    public function getFileDistribution($hours = 24)
    {
        return $this->service->getFileDistribution($hours);
    }

    /**
     * Get method distribution for analytics
     */
    public function getMethodDistribution($hours = 24)
    {
        return $this->service->getMethodDistribution($hours);
    }

    /**
     * Get top error sources for analytics
     */
    public function getTopErrorSources($hours = 24)
    {
        return $this->service->getTopErrorSources($hours);
    }

    /**
     * Get performance metrics for analytics
     */
    public function getPerformanceMetrics($hours = 24)
    {
        return $this->service->getPerformanceMetrics($hours);
    }

    /**
     * Export analytics data as CSV
     */
    public function exportAnalyticsCSV($hours = 24)
    {
        return $this->service->exportAnalyticsCSV($hours);
    }

    /**
     * Export all data
     */
    public function exportAllData()
    {
        return $this->service->exportAllData();
    }

    /**
     * Get storage size information
     */
    public function getStorageSize()
    {
        return $this->service->getStorageSize();
    }

    /**
     * Get total error count
     */
    public function getTotalErrorCount()
    {
        return $this->service->getTotalErrorCount();
    }

    /**
     * Clear all error logs
     */
    public function clearAllLogs()
    {
        return $this->service->clearAllLogs();
    }
}
