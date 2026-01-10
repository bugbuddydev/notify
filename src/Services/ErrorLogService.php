<?php

namespace Ade\BugBell\Services;

use Ade\BugBell\Repositories\Contracts\ErrorLogRepositoryInterface;
use Ade\BugBell\Repositories\SettingsRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Throwable;

class ErrorLogService
{
    protected $repository;

    protected $config;

    protected $settings;

    public function __construct(ErrorLogRepositoryInterface $repository)
    {
        $this->repository = $repository;
        $this->config = Config::get('bugbell');
        $this->settings = app(SettingsRepository::class);
    }

    /**
     * Log an error
     */
    public function logError(Throwable $exception, array $context = []): bool
    {
        // Use SettingsRepository instead of Config to check if enabled
        if (! ($this->settings->get('error_logging.enabled', true))) {
            return false;
        }

        $errorData = $this->prepareErrorData($exception, $context);
        $result = $this->repository->create($errorData);

        // Clean up old entries (async or on schedule)
        $this->cleanup();

        return $result;
    }

    /**
     * Prepare error data for storage
     */
    protected function prepareErrorData(Throwable $exception, array $context = []): array
    {
        $request = null;
        try {
            $request = Request::capture();
        } catch (\Exception $e) {
            Log::warning('Could not capture request for error logging: '.$e->getMessage());
        }

        return [
            'id' => uniqid('error_', true),
            'message' => $exception->getMessage(),
            'code' => $exception->getCode(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'request_uri' => $request ? $request->getRequestUri() : null,
            'request_method' => $request ? $request->getMethod() : null,
            'request_data' => $request ? json_encode($this->scrubData($request->all(), 'fields')) : null,
            'headers' => $request ? json_encode($this->scrubData($request->header(), 'headers')) : null,
            'user_id' => Auth::id(),
            'user_agent' => $request ? $request->userAgent() : null,
            'ip_address' => $request ? $request->ip() : null,
            'context' => json_encode($context),
            'occurred_at' => Carbon::now()->toISOString(),
            'created_at' => Carbon::now()->toISOString(),
            'notified' => false, // Default to false
        ];
    }

    /**
     * Scrub sensitive data from array
     */
    protected function scrubData(array $data, string $type = 'fields'): array
    {
        $scrubFields = $this->config['security']['scrub_'.$type] ?? [];

        if (empty($scrubFields)) {
            return $data;
        }

        $scrubbed = [];
        foreach ($data as $key => $value) {
            $isSensitive = false;
            foreach ($scrubFields as $field) {
                if (stripos($key, $field) !== false) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $scrubbed[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $scrubbed[$key] = $this->scrubData($value, $type);
            } else {
                $scrubbed[$key] = $value;
            }
        }

        return $scrubbed;
    }

    /**
     * Get error by ID
     */
    public function getErrorById(string $id): ?array
    {
        return $this->repository->findById($id);
    }

    /**
     * Get recent errors
     */
    public function getRecentErrors(int $hours = 24, int $limit = 50, ?string $search = null, ?string $file = null): array
    {
        return $this->repository->getRecent($hours, $limit, $search, $file);
    }

    /**
     * Get paginated errors
     */
    public function getPaginatedErrors(int $page = 1, int $perPage = 20, int $hours = 24, ?string $search = null): array
    {
        return $this->repository->getPaginated($page, $perPage, $hours, $search);
    }

    /**
     * Search errors
     */
    public function searchErrors(string $query, int $limit = 20): array
    {
        return $this->repository->search($query, $limit);
    }

    /**
     * Get error count
     */
    public function getErrorCount(int $hours = 24): int
    {
        return $this->repository->getCount($hours);
    }

    /**
     * Get top errors
     */
    public function getTopErrors(int $hours = 24, int $limit = 5): array
    {
        return $this->repository->getTopErrors($hours, $limit);
    }

    /**
     * Get last error
     */
    public function getLastError(): ?array
    {
        return $this->repository->getLastError();
    }

    /**
     * Get error counts grouped by message
     */
    public function getErrorCounts(int $hours = 24): array
    {
        return $this->repository->getErrorCounts($hours);
    }

    /**
     * Get error rate per hour
     */
    public function getErrorRate(int $hours = 24): float
    {
        $totalErrors = $this->repository->getCount($hours);

        return $hours > 0 ? $totalErrors / $hours : 0;
    }

    /**
     * Get unique error count
     */
    public function getUniqueErrorCount(int $hours = 24): int
    {
        $counts = $this->repository->getErrorCounts($hours);

        return count($counts);
    }

    /**
     * Clear old logs
     */
    public function clearOldLogs(int $days = 7): int
    {
        return $this->repository->deleteOld($days);
    }

    /**
     * Clear all logs
     */
    public function clearAllLogs(): bool
    {
        return $this->repository->deleteAll();
    }

    /**
     * Get total error count
     */
    public function getTotalErrorCount(): int
    {
        return $this->repository->getTotalCount();
    }

    /**
     * Clean up old entries
     */
    protected function cleanup(): void
    {
        // Use SettingsRepository instead of Config
        $retentionDays = $this->settings->get('error_logging.retention_days', 30);
        $this->repository->deleteOld($retentionDays);
    }

    /**
     * Get trends data for analytics
     */
    public function getTrendsData(int $hours = 24): array
    {
        return [
            'trend' => 'stable',
            'change_percentage' => 0,
            'period' => $hours.' hours',
        ];
    }

    /**
     * Get file distribution for analytics
     */
    public function getFileDistribution(int $hours = 24): array
    {
        return [];
    }

    /**
     * Get method distribution for analytics
     */
    public function getMethodDistribution(int $hours = 24): array
    {
        return [];
    }

    /**
     * Get top error sources for analytics
     */
    public function getTopErrorSources(int $hours = 24): array
    {
        return [];
    }

    /**
     * Get performance metrics for analytics
     */
    public function getPerformanceMetrics(int $hours = 24): array
    {
        return [
            'avg_response_time' => 0,
            'uptime_percentage' => 100,
            'error_rate' => $this->getErrorRate($hours),
        ];
    }

    /**
     * Export analytics data as CSV
     */
    public function exportAnalyticsCSV(int $hours = 24): string
    {
        return '';
    }

    /**
     * Export all data
     */
    public function exportAllData(): array
    {
        return [];
    }

    /**
     * Get storage size information
     */
    public function getStorageSize(): int
    {
        return 0;
    }
}
