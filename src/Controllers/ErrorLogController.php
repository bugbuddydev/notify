<?php

namespace Ade\BugBell\Controllers;

use Ade\BugBell\Services\ErrorLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Response;

class ErrorLogController
{
    protected $errorLogService;

    protected $config;

    public function __construct(ErrorLogService $errorLogService)
    {
        $this->errorLogService = $errorLogService;
        $this->config = config('bugbell');
    }

    /**
     * Log an error via API
     */
    public function logError(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string',
            'code' => 'nullable|integer',
            'file' => 'nullable|string',
            'line' => 'nullable|integer',
            'trace' => 'nullable|string',
            'request_method' => 'nullable|string',
            'request_uri' => 'nullable|string',
            'request_data' => 'nullable|string',
            'user_agent' => 'nullable|string',
            'ip_address' => 'nullable|string',
            'user_id' => 'nullable|string',
        ]);

        try {
            $errorData = $request->all();
            $errorData['occurred_at'] = Carbon::now()->toISOString();

            // Create a custom exception to pass to the logger
            $exception = new \Exception($errorData['message'], $errorData['code'] ?? 0);

            // Generate a unique ID for this error
            $errorId = uniqid('error_', true);
            $errorData['id'] = $errorId;

            $this->errorLogService->logError($exception, $errorData);

            return Response::json([
                'success' => true,
                'error_id' => $errorId,
                'message' => 'Error logged successfully',
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to log error: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get recent errors with advanced filtering
     */
    public function getRecentErrors(Request $request): JsonResponse
    {
        $hours = $request->get('hours', 24);
        $limit = $request->get('limit', 50);
        $search = $request->get('search');
        $file = $request->get('file');

        try {
            $errors = $this->errorLogService->getRecentErrors($hours, $limit, $search, $file);

            return Response::json([
                'success' => true,
                'data' => $errors,
                'hours' => $hours,
                'limit' => $limit,
                'filters' => [
                    'search' => $search,
                    'file' => $file,
                ],
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to retrieve recent errors',
            ], 500);
        }
    }

    /**
     * Get paginated error logs
     */
    public function getPaginatedErrors(Request $request): JsonResponse
    {
        $page = $request->get('page', 1);
        $limit = $request->get('limit', 25);
        $hours = $request->get('hours', 24);

        try {
            $result = $this->errorLogService->getPaginatedErrors($page, $limit, $hours);

            return Response::json([
                'success' => true,
                'data' => $result['data'],
                'total' => $result['total'],
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to load error logs',
            ], 500);
        }
    }

    /**
     * Get error by ID
     */
    public function getErrorById($id): JsonResponse
    {
        try {
            $error = $this->errorLogService->getErrorById($id);

            if (! $error) {
                return Response::json([
                    'success' => false,
                    'message' => 'Error not found',
                ], 404);
            }

            return Response::json([
                'success' => true,
                'data' => $error,
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to load error details',
            ], 500);
        }
    }

    /**
     * Search errors
     */
    public function searchErrors(Request $request): JsonResponse
    {
        $query = $request->get('q');
        $page = $request->get('page', 1);
        $limit = $request->get('limit', 25);
        $hours = $request->get('hours', 24);
        $severity = $request->get('severity');
        $method = $request->get('method');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $caseSensitive = $request->get('case_sensitive', false);
        $regex = $request->get('regex', false);
        $includeTrace = $request->get('include_trace', true);
        $sortBy = $request->get('sort_by', 'occurred_at');

        if (! $query) {
            return Response::json([
                'success' => false,
                'message' => 'Search query is required',
            ], 400);
        }

        try {
            // Note: Advanced search parameters not yet implemented in service
            $results = $this->errorLogService->searchErrors($query, $limit);
            $result = [
                'data' => array_slice($results, ($page - 1) * $limit, $limit),
                'total' => count($results),
                'current_page' => $page,
                'last_page' => ceil(count($results) / $limit),
            ];

            return Response::json([
                'success' => true,
                'data' => $result['data'],
                'total' => $result['total'],
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Search failed',
            ], 500);
        }
    }

    /**
     * Get error statistics
     */
    public function getStats(Request $request): JsonResponse
    {
        $hours = $request->get('hours', 24);

        try {
            $totalErrors = $this->errorLogService->getErrorCount($hours);
            $uniqueErrors = $this->errorLogService->getUniqueErrorCount($hours);
            $lastError = $this->errorLogService->getLastError();
            $errorRate = $this->errorLogService->getErrorRate($hours);

            // Calculate today's errors (last 24 hours)
            $todayCount = $this->errorLogService->getErrorCount(24);

            $stats = [
                'total_errors' => $totalErrors,
                'unique_errors' => $uniqueErrors,
                'last_error' => $lastError ? Carbon::parse($lastError['occurred_at'] ?? $lastError['created_at'])->diffForHumans() : null,
                'error_rate' => $errorRate,
                'today_count' => $todayCount, // For sidebar compatibility
                'critical_count' => 0, // Placeholder - can be enhanced with severity detection
            ];

            return Response::json([
                'success' => true,
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to load statistics',
            ], 500);
        }
    }

    /**
     * Get top errors for severity distribution chart
     */
    public function getTopErrors(Request $request): JsonResponse
    {
        $hours = $request->get('hours', 24);
        $limit = $request->get('limit', 10);

        try {
            $topErrors = $this->errorLogService->getTopErrors($hours, $limit);

            return Response::json([
                'success' => true,
                'data' => $topErrors,
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to load top errors',
            ], 500);
        }
    }

    /**
     * Get hourly statistics for timeline chart
     */
    public function getHourlyStats(Request $request): JsonResponse
    {
        $hours = $request->get('hours', 24);

        try {
            // Get errors grouped by hour
            $errors = $this->errorLogService->getRecentErrors($hours, 10000); // Get all errors for the period

            // Group by hour
            $hourlyData = [];
            foreach ($errors as $error) {
                $timestamp = strtotime($error['occurred_at'] ?? $error['created_at'] ?? 'now');
                $hour = date('Y-m-d H:00', $timestamp);

                if (! isset($hourlyData[$hour])) {
                    $hourlyData[$hour] = 0;
                }
                $hourlyData[$hour]++;
            }

            // Format for chart
            $timelineData = [];
            foreach ($hourlyData as $hour => $count) {
                $timelineData[] = [
                    'hour' => date('H:i', strtotime($hour)),
                    'count' => $count,
                ];
            }

            // Sort by hour
            usort($timelineData, function ($a, $b) {
                return strcmp($a['hour'], $b['hour']);
            });

            return Response::json([
                'success' => true,
                'data' => $timelineData,
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to load hourly statistics',
                'data' => [], // Return empty array on error
            ], 500);
        }
    }

    /**
     * Get analytics data
     */
    public function getAnalytics(Request $request): JsonResponse
    {
        $hours = $request->get('hours', 24);

        try {
            $trendsData = $this->errorLogService->getTrendsData($hours);
            $fileDistribution = $this->errorLogService->getFileDistribution($hours);
            $methodDistribution = $this->errorLogService->getMethodDistribution($hours);
            $topErrorSources = $this->errorLogService->getTopErrorSources($hours);
            $performanceMetrics = $this->errorLogService->getPerformanceMetrics($hours);

            return Response::json([
                'success' => true,
                'data' => [
                    'trends_data' => $trendsData,
                    'file_distribution' => $fileDistribution,
                    'method_distribution' => $methodDistribution,
                    'top_error_sources' => $topErrorSources,
                    'avg_response_time' => $performanceMetrics['avg_response_time'],
                    'uptime_percentage' => $performanceMetrics['uptime_percentage'],
                    'error_rate' => $performanceMetrics['error_rate'],
                ],
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to load analytics data',
            ], 500);
        }
    }

    /**
     * Clear old logs
     */
    public function clearOldLogs(Request $request): JsonResponse
    {
        $days = $request->get('days', 30);

        try {
            $deletedCount = $this->errorLogService->clearOldLogs($days);

            return Response::json([
                'success' => true,
                'deleted_count' => $deletedCount,
                'message' => "Cleared {$deletedCount} old error logs",
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to clear logs',
            ], 500);
        }
    }

    /**
     * Clear all error logs
     */
    public function clearAllLogs(): JsonResponse
    {
        try {
            $this->errorLogService->clearAllLogs();

            return Response::json([
                'success' => true,
                'message' => 'All error logs have been cleared.',
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to clear error logs.',
            ], 500);
        }
    }

    /**
     * Export analytics data
     */
    public function exportAnalytics(Request $request): JsonResponse
    {
        $hours = $request->get('hours', 24);

        try {
            $csv = $this->errorLogService->exportAnalyticsCSV($hours);

            return Response::json([
                'success' => true,
                'data' => [
                    'csv' => $csv,
                ],
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to export data',
            ], 500);
        }
    }

    /**
     * Export all data as CSV
     */
    public function exportAllData()
    {
        try {
            $errors = $this->errorLogService->getRecentErrors(24 * 365, 10000); // Last year, max 10k

            // Generate CSV
            $csv = "ID,Message,Code,File,Line,Request URI,Request Method,IP Address,User Agent,Occurred At\n";

            foreach ($errors as $error) {
                $csv .= sprintf(
                    '"%s","%s",%s,"%s",%s,"%s","%s","%s","%s","%s"'."\n",
                    $error['id'] ?? '',
                    str_replace('"', '""', $error['message'] ?? ''),
                    $error['code'] ?? '',
                    str_replace('"', '""', $error['file'] ?? ''),
                    $error['line'] ?? '',
                    str_replace('"', '""', $error['request_uri'] ?? ''),
                    $error['request_method'] ?? '',
                    $error['ip_address'] ?? '',
                    str_replace('"', '""', $error['user_agent'] ?? ''),
                    $error['occurred_at'] ?? ''
                );
            }

            return Response::make($csv, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="error-logs-'.date('Y-m-d').'.csv"',
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to export data: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get system information
     */
    public function getSystemInfo(): JsonResponse
    {
        try {
            $storageUsed = $this->errorLogService->getStorageSize();
            $totalErrors = $this->errorLogService->getTotalErrorCount();

            return Response::json([
                'success' => true,
                'data' => [
                    'storage_used' => $storageUsed,
                    'total_errors' => $totalErrors,
                ],
            ]);
        } catch (\Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Failed to load system info',
            ], 500);
        }
    }
}
