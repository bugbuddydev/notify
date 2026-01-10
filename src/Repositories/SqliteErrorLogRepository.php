<?php

namespace Ade\BugBell\Repositories;

use Ade\BugBell\Repositories\Contracts\ErrorLogRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * SQLite Error Log Repository
 *
 * This repository uses an isolated SQLite database connection that is completely
 * independent from the project's main database connection.
 *
 * IMPORTANT NOTES:
 * - This package ALWAYS uses SQLite, regardless of the project's database driver
 * - The connection name is 'ade_bugbell_sqlite' (unique to avoid conflicts)
 * - The database file is stored separately (default: storage/logs/slack_error_logs.sqlite)
 * - This will work with projects using MySQL, PostgreSQL, SQL Server, or any other database
 * - The package's SQLite connection will NOT interfere with the project's database
 */
class SqliteErrorLogRepository implements ErrorLogRepositoryInterface
{
    protected $config;

    protected $connection;

    protected $table;

    protected static $databaseConnection = null;

    protected static $databaseInitialized = false;

    public function __construct()
    {
        $this->config = Config::get('bugbell');
        // Use the isolated SQLite connection configured in ServiceProvider
        $this->connection = 'ade_bugbell_sqlite';
        $this->table = $this->config['database']['table'] ?? 'slack_error_logs';
    }

    /**
     * Store an error log
     */
    public function create(array $errorData): bool
    {
        try {
            // Encrypt sensitive fields if encryption is enabled
            if ($this->config['security']['encrypt_storage'] ?? false) {
                $errorData = $this->encryptData($errorData);
            }

            DB::connection($this->connection)
                ->table($this->table)
                ->insert($errorData);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to log error to SQLite: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Get error by ID
     */
    public function findById(string $id): ?array
    {
        try {
            $result = DB::connection($this->connection)
                ->table($this->table)
                ->where('id', $id)
                ->first();

            if (! $result) {
                return null;
            }

            $data = (array) $result;

            // Decrypt if needed (we try to decrypt even if encryption is currently disabled,
            // to handle previously encrypted data)
            return $this->decryptData($data);
        } catch (\Exception $e) {
            Log::error('Failed to get error by ID from SQLite: '.$e->getMessage());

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

            $query = DB::connection($this->connection)
                ->table($this->table)
                ->where('occurred_at', '>=', $cutoff->toISOString());

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('message', 'like', "%{$search}%")
                        ->orWhere('trace', 'like', "%{$search}%");
                });
            }

            if ($file) {
                $query->where('file', 'like', "%{$file}%");
            }

            $results = $query->orderBy('occurred_at', 'desc')
                ->limit($limit)
                ->get();

            return $results->map(function ($item) {
                return $this->decryptData((array) $item);
            })->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to get recent errors from SQLite: '.$e->getMessage());

            return [];
        }
    }

    /**
     * Get paginated errors
     */
    public function getPaginated(int $page = 1, int $perPage = 20, int $hours = 24, ?string $search = null): array
    {
        try {
            $since = Carbon::now()->subHours($hours);

            $query = DB::connection($this->connection)
                ->table($this->table)
                ->where('occurred_at', '>=', $since->toISOString());

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('message', 'like', "%{$search}%")
                        ->orWhere('file', 'like', "%{$search}%");
                });
            }

            $total = $query->count();
            $lastPage = ceil($total / $perPage);

            $data = $query->orderBy('occurred_at', 'desc')
                ->offset(($page - 1) * $perPage)
                ->limit($perPage)
                ->get()
                ->map(function ($item) {
                    return $this->decryptData((array) $item);
                })
                ->toArray();

            return [
                'data' => $data,
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get paginated errors from SQLite: '.$e->getMessage());

            return [
                'data' => [],
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => 0,
                'last_page' => 1,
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

            $results = DB::connection($this->connection)
                ->table($this->table)
                ->where(function ($q) use ($queryLower) {
                    $q->whereRaw('LOWER(message) LIKE ?', ['%'.$queryLower.'%'])
                        ->orWhereRaw('LOWER(file) LIKE ?', ['%'.$queryLower.'%'])
                        ->orWhereRaw('LOWER(trace) LIKE ?', ['%'.$queryLower.'%']);
                })
                ->orderBy('occurred_at', 'desc')
                ->limit($limit)
                ->get();

            return $results->map(function ($item) {
                return $this->decryptData((array) $item);
            })->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to search errors from SQLite: '.$e->getMessage());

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

            return DB::connection($this->connection)
                ->table($this->table)
                ->where('occurred_at', '>=', $cutoff->toISOString())
                ->count();
        } catch (\Exception $e) {
            Log::error('Failed to get error count from SQLite: '.$e->getMessage());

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

            $results = DB::connection($this->connection)
                ->table($this->table)
                ->selectRaw('message, COUNT(*) as count')
                ->where('occurred_at', '>=', $cutoff->toISOString())
                ->groupBy('message')
                ->orderBy('count', 'desc')
                ->limit($limit)
                ->get();

            return $results->map(function ($item) {
                // If message is encrypted, we can't really group effectively without a hash column,
                // but we can at least decrypt the message for display if it was grouped (which it won't be if randomized)
                // This is a known limitation of encryption without blind indexing.
                try {
                    $item->message = Crypt::decryptString($item->message);
                } catch (\Exception $e) {
                }

                return [
                    'message' => $item->message,
                    'count' => $item->count,
                ];
            })->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to get top errors from SQLite: '.$e->getMessage());

            return [];
        }
    }

    /**
     * Get last error
     */
    public function getLastError(): ?array
    {
        try {
            $result = DB::connection($this->connection)
                ->table($this->table)
                ->orderBy('occurred_at', 'desc')
                ->first();

            return $result ? $this->decryptData((array) $result) : null;
        } catch (\Exception $e) {
            Log::error('Failed to get last error from SQLite: '.$e->getMessage());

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

            $errors = DB::connection($this->connection)
                ->table($this->table)
                ->where('occurred_at', '>=', $cutoff->toISOString())
                ->get()
                ->groupBy('message')
                ->map(function ($group) {
                    $first = $group->first();
                    $message = $first->message;
                    try {
                        $message = Crypt::decryptString($message);
                    } catch (\Exception $e) {
                    }

                    return [
                        'message' => $message,
                        'count' => $group->count(),
                        'last_occurred' => $first->occurred_at,
                        'file' => $first->file,
                        'line' => $first->line,
                    ];
                })
                ->sortByDesc('count')
                ->values()
                ->toArray();

            return $errors;
        } catch (\Exception $e) {
            Log::error('Failed to get error counts from SQLite: '.$e->getMessage());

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

            return DB::connection($this->connection)
                ->table($this->table)
                ->where('occurred_at', '<', $cutoff->toISOString())
                ->delete();
        } catch (\Exception $e) {
            Log::error('Failed to delete old errors from SQLite: '.$e->getMessage());

            return 0;
        }
    }

    /**
     * Delete all errors
     */
    public function deleteAll(): bool
    {
        try {
            DB::connection($this->connection)
                ->table($this->table)
                ->delete();

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to delete all errors from SQLite: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Get total error count
     */
    public function getTotalCount(): int
    {
        try {
            return DB::connection($this->connection)
                ->table($this->table)
                ->count();
        } catch (\Exception $e) {
            Log::error('Failed to get total error count from SQLite: '.$e->getMessage());

            return 0;
        }
    }

    /**
     * Encrypt sensitive fields
     */
    protected function encryptData(array $data): array
    {
        $encryptedFields = ['message', 'context', 'request_data', 'headers', 'trace'];

        foreach ($encryptedFields as $field) {
            if (isset($data[$field]) && ! empty($data[$field])) {
                try {
                    $data[$field] = Crypt::encryptString($data[$field]);
                } catch (\Exception $e) {
                    // If encryption fails, keep original
                }
            }
        }

        return $data;
    }

    /**
     * Decrypt sensitive fields
     */
    protected function decryptData(array $data): array
    {
        $encryptedFields = ['message', 'context', 'request_data', 'headers', 'trace'];

        foreach ($encryptedFields as $field) {
            if (isset($data[$field]) && ! empty($data[$field])) {
                try {
                    // Only try to decrypt if it looks like an encrypted string
                    // (Laravel encrypted strings are usually long and base64 encoded)
                    if (strlen($data[$field]) > 50) {
                        $data[$field] = Crypt::decryptString($data[$field]);
                    }
                } catch (\Exception $e) {
                    // Not encrypted or decryption failed, keep as is
                }
            }
        }

        return $data;
    }
}
