<?php

declare(strict_types=1);

namespace App\Modules\CallEvent\Repositories;

use App\Modules\CallEvent\Contracts\CallEventRepositoryInterface;
use App\Modules\CallEvent\DTOs\CallEventDTO;
use App\Modules\CallEvent\Models\CallEventLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

final class PostgresCallEventRepository implements CallEventRepositoryInterface
{
    public function create(CallEventDTO $dto): CallEventLog
    {
        return CallEventLog::create([
            'call_id' => $dto->callId,
            'event_type' => $dto->eventType,
            'payload' => $dto->toArray(),
        ]);
    }

    public function findByCallId(string $callId): ?CallEventLog
    {
        return CallEventLog::where('call_id', $callId)
            ->latest('created_time')
            ->first();
    }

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
    ): LengthAwarePaginator {
        $query = CallEventLog::query();

        if ($callId !== null) {
            $query->where('call_id', 'like', "%{$callId}%");
        }

        if ($callerNumber !== null) {
            $query->whereJsonContains('payload->caller_number', $callerNumber);
        }

        if ($calleeNumber !== null) {
            $query->whereJsonContains('payload->callee_number', $calleeNumber);
        }

        if ($eventType !== null) {
            $query->where('event_type', $eventType);
        }

        if ($dateFrom !== null) {
            $query->where('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $query->where('created_at', '<=', $dateTo);
        }

        if ($minDuration !== null) {
            $query->whereJsonContains('payload->duration', '>=', $minDuration);
        }

        if ($maxDuration !== null) {
            $query->whereJsonContains('payload->duration', '<=', $maxDuration);
        }

        $allowedSortColumns = ['created_at', 'call_id', 'event_type'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'created_at';
        }

        $sortOrder = strtolower($sortOrder) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortBy, $sortOrder)
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function getByCallId(string $callId): array
    {
        return CallEventLog::where('call_id', $callId)
            ->orderBy('created_at', 'asc')
            ->get()
            ->toArray();
    }

    public function getKpis(?int $dateFrom = null, ?int $dateTo = null): array
    {
        $query = CallEventLog::query();

        if ($dateFrom !== null) {
            $query->where('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $query->where('created_at', '<=', $dateTo);
        }

        $totalCalls = $query->distinct('call_id')->count('call_id');

        $answeredCalls = (clone $query)
            ->where('event_type', 'call_answered')
            ->distinct('call_id')
            ->count('call_id');

        $endedCalls = (clone $query)
            ->where('event_type', 'call_ended')
            ->get();

        $totalDuration = $endedCalls->sum(fn ($log) => $log->payload['duration'] ?? 0);

        $answerRate = $totalCalls > 0 ? round(($answeredCalls / $totalCalls) * 100, 2) : 0;
        $avgDuration = $endedCalls->count() > 0 ? round($totalDuration / $endedCalls->count(), 2) : 0;

        return [
            'total_calls' => $totalCalls,
            'answered_calls' => $answeredCalls,
            'missed_calls' => $totalCalls - $answeredCalls,
            'answer_rate' => $answerRate,
            'avg_duration_seconds' => $avgDuration,
            'total_talk_time_seconds' => $totalDuration,
        ];
    }

    public function getVolumeByHour(?int $dateFrom = null, ?int $dateTo = null): array
    {
        $query = CallEventLog::query();

        if ($dateFrom !== null) {
            $query->where('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $query->where('created_at', '<=', $dateTo);
        }

        $results = $query->selectRaw('HOUR(FROM_UNIXTIME(created_at)) as hour, COUNT(DISTINCT call_id) as count')
            ->groupBy('hour')
            ->orderBy('hour')
            ->get()
            ->keyBy('hour')
            ->toArray();

        $volume = [];
        for ($h = 0; $h < 24; $h++) {
            $volume[$h] = $results[$h]['count'] ?? 0;
        }

        return $volume;
    }

    public function getVolumeByDay(?int $dateFrom = null, ?int $dateTo = null): array
    {
        $query = CallEventLog::query();

        if ($dateFrom !== null) {
            $query->where('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $query->where('created_at', '<=', $dateTo);
        }

        $results = $query->selectRaw('DAYOFWEEK(FROM_UNIXTIME(created_at)) as day, COUNT(DISTINCT call_id) as count')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day')
            ->toArray();

        // MySQL DAYOFWEEK: 1=Sunday, 7=Saturday. Convert to 0=Monday..6=Sunday
        $volume = [];
        for ($d = 0; $d < 7; $d++) {
            $mysqlDay = $d + 2; // 0=Monday -> 2, 6=Sunday -> 1
            if ($mysqlDay > 7) $mysqlDay = 1;
            $volume[$d] = $results[$mysqlDay]['count'] ?? 0;
        }

        return $volume;
    }
}