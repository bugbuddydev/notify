<?php

namespace Ade\BugBell\Repositories;

use Ade\BugBell\Repositories\Contracts\ErrorLogRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class RedisErrorLogRepository implements ErrorLogRepositoryInterface
{
    protected $config;

    protected $prefix;

    public function __construct()
    {
        $this->config = Config::get('bugbell');
        $this->prefix = $this->config['redis']['prefix'];
    }

    /**
     * Store an error log
     */
    public function create(array $errorData): bool
    {
        try {
            $key = $this->prefix.$errorData['id'];

            Cache::store('redis')->put(
                $key,
                $errorData,
                Carbon::now()->addDays($this->config['error_logging']['retention_days'])
            );

            // Store in sorted set for easy retrieval by date
            $score = Carbon::parse($errorData['occurred_at'])->timestamp;
            Cache::store('redis')->put(
                $this->prefix.'index:'.$errorData['id'],
                $score,
                Carbon::now()->addDays($this->config['error_logging']['retention_days'])
            );

            // Add to keys list
            $keys = Cache::store('redis')->get($this->prefix.'keys', []);
            if (! in_array($errorData['id'], $keys)) {
                $keys[] = $errorData['id'];
                Cache::store('redis')->put($this->prefix.'keys', $keys);
            }

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to log error to Redis: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Get error by ID
     */
    public function findById(string $id): ?array
    {
        try {
            $key = $this->prefix.$id;
            $error = Cache::store('redis')->get($key);

            return $error ? (array) $error : null;
        } catch (\Exception $e) {
            Log::error('Failed to get error by ID from Redis: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Get recent errors with filters
     */
    public function getRecent(int $hours = 24, int $limit = 50, ?string $search = null, ?string $file = null): array
    {
        try {
            $cutoff = Carbon::now()->subHours($hours);
            $errors = [];
            $keys = Cache::store('redis')->get($this->prefix.'keys', []);
            $count = 0;

            foreach ($keys as $key) {
                if ($count >= $limit) {
                    break;
                }

                $error = Cache::store('redis')->get($this->prefix.$key);
                if ($error && isset($error['occurred_at'])) {
                    $errorTime = Carbon::parse($error['occurred_at']);
                    if ($errorTime->gte($cutoff)) {
                        // Apply search filter
                        if ($search) {
                            $message = strtolower($error['message'] ?? '');
                            $trace = strtolower($error['trace'] ?? '');
                            $searchLower = strtolower($search);

                            if (strpos($message, $searchLower) === false && strpos($trace, $searchLower) === false) {
                                continue;
                            }
                        }

                        // Apply file filter
                        if ($file) {
                            $errorFile = strtolower($error['file'] ?? '');
                            $fileLower = strtolower($file);

                            if (strpos($errorFile, $fileLower) === false) {
                                continue;
                            }
                        }

                        $errors[] = (array) $error;
                        $count++;
                    }
                }
            }

            // Sort by occurred_at descending
            usort($errors, function ($a, $b) {
                return strtotime($b['occurred_at']) - strtotime($a['occurred_at']);
            });

            return array_slice($errors, 0, $limit);
        } catch (\Exception $e) {
            Log::error('Failed to get recent errors from Redis: '.$e->getMessage());

            return [];
        }
    }

    /**
     * Get paginated errors
     */
    public function getPaginated(int $page = 1, int $perPage = 20, int $hours = 24, ?string $search = null): array
    {
        try {
            $since = Carbon::now()->subHours($hours)->timestamp;
            $offset = ($page - 1) * $perPage;
            $errors = [];
            $keys = Cache::store('redis')->get($this->prefix.'keys', []);

            foreach ($keys as $key) {
                $error = Cache::store('redis')->get($this->prefix.$key);
                if ($error && Carbon::parse($error['occurred_at'])->timestamp >= $since) {
                    // Apply search filter if provided
                    if ($search) {
                        $searchLower = strtolower($search);
                        $messageLower = strtolower($error['message'] ?? '');
                        $fileLower = strtolower($error['file'] ?? '');

                        if (strpos($messageLower, $searchLower) === false &&
                            strpos($fileLower, $searchLower) === false) {
                            continue;
                        }
                    }
                    $errors[] = (array) $error;
                }
            }

            $total = count($errors);
            $sorted = collect($errors)->sortByDesc('occurred_at')->values()->toArray();
            $paginated = array_slice($sorted, $offset, $perPage);

            return [
                'data' => $paginated,
                'total' => $total,
                'current_page' => $page,
                'per_page' => $perPage,
                'last_page' => ceil($total / $perPage),
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get paginated errors from Redis: '.$e->getMessage());

            return [
                'data' => [],
                'total' => 0,
                'current_page' => $page,
                'per_page' => $perPage,
                'last_page' => 0,
            ];
        }
    }

    /**
     * Search errors
     */
    public function search(string $query, int $limit = 20): array
    {
        try {
            $queryLower = strtolower($query);
            $errors = [];
            $keys = Cache::store('redis')->get($this->prefix.'keys', []);

            foreach ($keys as $key) {
                $error = Cache::store('redis')->get($this->prefix.$key);
                if ($error) {
                    $messageLower = strtolower($error['message'] ?? '');
                    $fileLower = strtolower($error['file'] ?? '');
                    $traceLower = strtolower($error['trace'] ?? '');

                    if (strpos($messageLower, $queryLower) !== false ||
                        strpos($fileLower, $queryLower) !== false ||
                        strpos($traceLower, $queryLower) !== false) {
                        $errors[] = (array) $error;

                        if (count($errors) >= $limit) {
                            break;
                        }
                    }
                }
            }

            return collect($errors)->sortByDesc('occurred_at')->values()->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to search errors from Redis: '.$e->getMessage());

            return [];
        }
    }

    /**
     * Get error count for time range
     */
    public function getCount(int $hours = 24): int
    {
        try {
            $cutoff = Carbon::now()->subHours($hours);
            $count = 0;
            $keys = Cache::store('redis')->get($this->prefix.'keys', []);

            foreach ($keys as $key) {
                $error = Cache::store('redis')->get($this->prefix.$key);
                if ($error && isset($error['occurred_at'])) {
                    $errorTime = Carbon::parse($error['occurred_at']);
                    if ($errorTime->gte($cutoff)) {
                        $count++;
                    }
                }
            }

            return $count;
        } catch (\Exception $e) {
            Log::error('Failed to get error count from Redis: '.$e->getMessage());

            return 0;
        }
    }

    /**
     * Get top errors by frequency
     */
    public function getTopErrors(int $hours = 24, int $limit = 5): array
    {
        try {
            $cutoff = Carbon::now()->subHours($hours);
            $errorCounts = [];
            $keys = Cache::store('redis')->get($this->prefix.'keys', []);

            foreach ($keys as $key) {
                $error = Cache::store('redis')->get($this->prefix.$key);
                if ($error && isset($error['occurred_at'])) {
                    $errorTime = Carbon::parse($error['occurred_at']);
                    if ($errorTime->gte($cutoff)) {
                        $message = $error['message'] ?? 'Unknown Error';
                        if (! isset($errorCounts[$message])) {
                            $errorCounts[$message] = 0;
                        }
                        $errorCounts[$message]++;
                    }
                }
            }

            // Sort by count descending and take top $limit
            arsort($errorCounts);
            $topErrors = array_slice($errorCounts, 0, $limit, true);

            $data = [];
            foreach ($topErrors as $message => $count) {
                $data[] = [
                    'message' => $message,
                    'count' => $count,
                ];
            }

            return $data;
        } catch (\Exception $e) {
            Log::error('Failed to get top errors from Redis: '.$e->getMessage());

            return [];
        }
    }

    /**
     * Get last error
     */
    public function getLastError(): ?array
    {
        try {
            $keys = Cache::store('redis')->get($this->prefix.'keys', []);
            $lastError = null;
            $latestTime = 0;

            foreach ($keys as $key) {
                $error = Cache::store('redis')->get($this->prefix.$key);
                if ($error && isset($error['occurred_at'])) {
                    $errorTime = strtotime($error['occurred_at']);
                    if ($errorTime > $latestTime) {
                        $latestTime = $errorTime;
                        $lastError = (array) $error;
                    }
                }
            }

            return $lastError;
        } catch (\Exception $e) {
            Log::error('Failed to get last error from Redis: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Get error counts grouped by message
     */
    public function getErrorCounts(int $hours = 24): array
    {
        try {
            $cutoff = Carbon::now()->subHours($hours);
            $errorGroups = [];
            $keys = Cache::store('redis')->get($this->prefix.'keys', []);

            foreach ($keys as $key) {
                $error = Cache::store('redis')->get($this->prefix.$key);
                if ($error && isset($error['occurred_at'])) {
                    $errorTime = Carbon::parse($error['occurred_at']);
                    if ($errorTime->gte($cutoff)) {
                        $message = $error['message'] ?? 'Unknown Error';
                        if (! isset($errorGroups[$message])) {
                            $errorGroups[$message] = [
                                'message' => $message,
                                'count' => 0,
                                'last_occurred' => $error['occurred_at'],
                                'file' => $error['file'] ?? null,
                                'line' => $error['line'] ?? null,
                            ];
                        }
                        $errorGroups[$message]['count']++;
                        if ($error['occurred_at'] > $errorGroups[$message]['last_occurred']) {
                            $errorGroups[$message]['last_occurred'] = $error['occurred_at'];
                            $errorGroups[$message]['file'] = $error['file'] ?? null;
                            $errorGroups[$message]['line'] = $error['line'] ?? null;
                        }
                    }
                }
            }

            // Sort by count descending
            usort($errorGroups, function ($a, $b) {
                return $b['count'] - $a['count'];
            });

            return $errorGroups;
        } catch (\Exception $e) {
            Log::error('Failed to get error counts from Redis: '.$e->getMessage());

            return [];
        }
    }

    /**
     * Delete old errors
     */
    public function deleteOld(int $days): int
    {
        try {
            $cutoff = Carbon::now()->subDays($days);
            $keys = Cache::store('redis')->get($this->prefix.'keys', []);
            $deletedCount = 0;

            foreach ($keys as $key) {
                $error = Cache::store('redis')->get($this->prefix.$key);
                if ($error && Carbon::parse($error['occurred_at']) < $cutoff) {
                    Cache::store('redis')->forget($this->prefix.$key);
                    Cache::store('redis')->forget($this->prefix.'index:'.$key);
                    $deletedCount++;
                }
            }

            // Update keys list
            $remainingKeys = array_filter($keys, function ($key) use ($cutoff) {
                $error = Cache::store('redis')->get($this->prefix.$key);

                return $error && Carbon::parse($error['occurred_at'])->gte($cutoff);
            });
            Cache::store('redis')->put($this->prefix.'keys', array_values($remainingKeys));

            return $deletedCount;
        } catch (\Exception $e) {
            Log::error('Failed to delete old errors from Redis: '.$e->getMessage());

            return 0;
        }
    }

    /**
     * Delete all errors
     */
    public function deleteAll(): bool
    {
        try {
            $keys = Cache::store('redis')->get($this->prefix.'keys', []);

            foreach ($keys as $key) {
                Cache::store('redis')->forget($this->prefix.$key);
                Cache::store('redis')->forget($this->prefix.'index:'.$key);
            }

            Cache::store('redis')->forget($this->prefix.'keys');

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to delete all errors from Redis: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Get total error count
     */
    public function getTotalCount(): int
    {
        try {
            $keys = Cache::store('redis')->get($this->prefix.'keys', []);

            return count($keys);
        } catch (\Exception $e) {
            Log::error('Failed to get total error count from Redis: '.$e->getMessage());

            return 0;
        }
    }
}
