<?php

declare(strict_types=1);

namespace App\Modules\CallEvent\Repositories;

use App\Modules\CallEvent\Contracts\CallEventRepositoryInterface;
use App\Modules\CallEvent\DTOs\CallEventDTO;
use App\Modules\CallEvent\Models\CallEventLog;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Collection;

final class PostgresCallEventRepository implements CallEventRepositoryInterface
{
    public function create(CallEventDTO $dto, string $idempotencyKey): CallEventLog
    {
        return CallEventLog::create([
            'call_id' => $dto->callId,
            'event_type' => $dto->eventType,
            'payload' => $dto->toArray(),
            'idempotency_key' => $idempotencyKey,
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
            $query->whereJsonContains('payload->duration', '>=', (string) $minDuration);
        }

        if ($maxDuration !== null) {
            $query->whereJsonContains('payload->duration', '<=', (string) $maxDuration);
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
            ->all();
    }

    public function getHistory(string $callId): Collection
    {
        return CallEventLog::where('call_id', $callId)
            ->orderBy('created_at', 'desc')
            ->get();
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

        // Use database-agnostic approach: get all records and aggregate in PHP
        // This avoids MySQL/PostgreSQL specific functions like HOUR(FROM_UNIXTIME())
        $logs = $query->get(['call_id', 'created_at']);

        $volume = array_fill(0, 24, 0);
        $seenCalls = [];

        foreach ($logs as $log) {
            $hour = Carbon::createFromTimestamp($log->created_at)->hour;
            $callId = $log->call_id;

            if (!isset($seenCalls[$hour][$callId])) {
                $seenCalls[$hour][$callId] = true;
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

        // Use database-agnostic approach
        $logs = $query->get(['call_id', 'created_at']);

        $volume = array_fill(0, 7, 0);
        $seenCalls = [];

        foreach ($logs as $log) {
            // Carbon dayOfWeek: 0=Sunday, 1=Monday...6=Saturday
            // Convert to 0=Monday...6=Sunday
            $dayOfWeek = Carbon::createFromTimestamp($log->created_at)->dayOfWeek;
            $dayIndex = $dayOfWeek === 0 ? 6 : $dayOfWeek - 1;
            $callId = $log->call_id;

            if (!isset($seenCalls[$dayIndex][$callId])) {
                $seenCalls[$dayIndex][$callId] = true;
                $volume[$dayIndex]++;
            }
        }

        return $volume;
    }
}
