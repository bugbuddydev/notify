<?php

namespace Ade\BugBell\Repositories\Contracts;

interface ErrorLogRepositoryInterface
{
    /**
     * Store an error log
     */
    public function create(array $errorData): bool;

    /**
     * Get error by ID
     */
    public function findById(string $id): ?array;

    /**
     * Get recent errors with filters
     */
    public function getRecent(int $hours = 24, int $limit = 50, ?string $search = null, ?string $file = null): array;

    /**
     * Get paginated errors
     */
    public function getPaginated(int $page = 1, int $perPage = 20, int $hours = 24, ?string $search = null): array;

    /**
     * Search errors
     */
    public function search(string $query, int $limit = 20): array;

    /**
     * Get error count for time range
     */
    public function getCount(int $hours = 24): int;

    /**
     * Get top errors by frequency
     */
    public function getTopErrors(int $hours = 24, int $limit = 5): array;

    /**
     * Get last error
     */
    public function getLastError(): ?array;

    /**
     * Get error counts grouped by message
     */
    public function getErrorCounts(int $hours = 24): array;

    /**
     * Delete old errors
     */
    public function deleteOld(int $days): int;

    /**
     * Delete all errors
     */
    public function deleteAll(): bool;

    /**
     * Get total error count
     */
    public function getTotalCount(): int;
}
