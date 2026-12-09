<?php

declare(strict_types=1);

namespace App\Modules\CallEvent\Contracts;

use App\Modules\CallEvent\DTOs\CallEventDTO;
use App\Modules\CallEvent\Models\CallEventLog;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface CallEventRepositoryInterface
{
    public function create(CallEventDTO $dto, string $idempotencyKey): CallEventLog;

    public function findByCallId(string $callId): ?CallEventLog;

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
     * Get call event history for a call_id.
     */
    public function getHistory(string $callId): Collection;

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
