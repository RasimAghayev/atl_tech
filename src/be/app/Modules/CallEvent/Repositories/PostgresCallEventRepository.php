<?php

declare(strict_types=1);

namespace App\Modules\CallEvent\Repositories;

use App\Modules\CallEvent\Contracts\CallEventRepositoryInterface;
use App\Modules\CallEvent\DTOs\CallEventDTO;
use App\Modules\CallEvent\Models\CallEventLog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

final class PostgresCallEventRepository implements CallEventRepositoryInterface
{
    public function create(CallEventDTO $dto, string $idempotencyKey): CallEventLog
    {
        return CallEventLog::firstOrCreate(
            ['idempotency_key' => $idempotencyKey],
            [
                'call_id' => $dto->callId,
                'event_type' => $dto->eventType,
                'payload' => $dto->toArray(),
                'idempotency_key' => $idempotencyKey,
            ]
        );
    }

    public function findByCallId(string $callId): ?CallEventLog
    {
        return CallEventLog::where('call_id', $callId)
            ->latest('created_at')
            ->first();
    }

    public function getHistory(string $callId): Collection
    {
        return CallEventLog::where('call_id', $callId)
            ->orderByDesc('created_at')
            ->get();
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
            // Escape LIKE metacharacters so user input cannot inject wildcards
            // (% / _) and broaden the match beyond the intended call_id.
            $escaped = addcslashes($callId, '%_\\');
            $query->where('call_id', 'like', "%{$escaped}%");
        }

        if ($callerNumber !== null) {
            $query->where('payload->caller_number', $callerNumber);
        }

        if ($calleeNumber !== null) {
            $query->where('payload->callee_number', $calleeNumber);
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

        $allowedSortColumns = ['created_at', 'call_id', 'event_type'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'created_at';
        }

        $sortOrder = strtolower($sortOrder) === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortBy, $sortOrder);

        // Duration lives in the payload JSON; filter in PHP to stay portable
        // across sqlite/pgsql/mysql (no portable numeric JSON comparison).
        if ($minDuration === null && $maxDuration === null) {
            return $query->paginate($perPage, ['*'], 'page', $page);
        }

        $records = $query->get()
            ->filter(static function (CallEventLog $log) use ($minDuration, $maxDuration): bool {
                $duration = $log->payload['duration'] ?? null;
                if ($duration === null) {
                    return false;
                }
                if ($minDuration !== null && $duration < $minDuration) {
                    return false;
                }
                if ($maxDuration !== null && $duration > $maxDuration) {
                    return false;
                }

                return true;
            })
            ->values();

        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $items = $records->forPage($page - 1, $perPage)->values();

        return new LengthAwarePaginator(
            $items,
            $records->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()],
        );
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

        $rows = $query->get(['call_id', 'created_at']);

        // Group in PHP (cross-DB: avoids MySQL-only FROM_UNIXTIME/HOUR).
        $volume = array_fill(0, 24, 0);
        $seen = [];
        foreach ($rows as $row) {
            $hour = (int) Carbon::parse($row->created_at)->format('H');
            $key = $hour.'|'.$row->call_id;
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $volume[$hour]++;
            }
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

        $rows = $query->get(['call_id', 'created_at']);

        // Group in PHP (cross-DB: avoids MySQL-only DAYOFWEEK/FROM_UNIXTIME).
        // dayOfWeekIso: 1=Monday..7=Sunday -> 0=Monday..6=Sunday.
        $volume = array_fill(0, 7, 0);
        $seen = [];
        foreach ($rows as $row) {
            $day = ((int) Carbon::parse($row->created_at)->dayOfWeekIso) - 1;
            $key = $day.'|'.$row->call_id;
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $volume[$day]++;
            }
        }

        return $volume;
    }
}
