<?php

declare(strict_types=1);

namespace App\Modules\CallEvent\Contracts;

use App\Modules\CallEvent\DTOs\CallEventDTO;
use App\Modules\CallEvent\Models\CallEventLog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface CallEventRepositoryInterface
{
    /**
     * Idempotent on $idempotencyKey: a retried submission of the same event
     * returns the already-existing row (check `wasRecentlyCreated` to tell
     * the two cases apart) instead of creating a duplicate.
     */
    public function create(CallEventDTO $dto, string $idempotencyKey): CallEventLog;

    public function findByCallId(string $callId): ?CallEventLog;

    /** @return Collection<int, CallEventLog> newest first */
    public function getHistory(string $callId): Collection;

    /**
     * Get paginated call events with filters.
     */
    public function getPaginated(
        ?string $callId = null,
        ?string $callerNumber = null,
        ?string $calleeNumber = null,
        ?string $eventType = null,
        ?int $dateFrom = null,
        ?int $dateTo = null,
        ?int $minDuration = null,
        ?int $maxDuration = null,
        int $perPage = 20,
        int $page = 1,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc'
    ): LengthAwarePaginator;

    /**
     * Get all events for a specific call_id (full call journey).
     */
    public function getByCallId(string $callId): array;

    /**
     * Get KPI statistics.
     */
    public function getKpis(?int $dateFrom = null, ?int $dateTo = null): array;

    /**
     * Get call volume by hour for a date range.
     */
    public function getVolumeByHour(?int $dateFrom = null, ?int $dateTo = null): array;

    /**
     * Get call volume by day for a date range.
     */
    public function getVolumeByDay(?int $dateFrom = null, ?int $dateTo = null): array;
}
