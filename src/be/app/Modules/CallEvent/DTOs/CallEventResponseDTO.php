<?php

declare(strict_types=1);

namespace App\Modules\CallEvent\DTOs;

use App\Modules\CallEvent\Enums\CallEventTypeEnum;
use App\Modules\CallEvent\Models\CallEventLog;
use Carbon\Carbon;

final readonly class CallEventResponseDTO
{
    public function __construct(
        public int $id,
        public string $callId,
        public string $callerNumber,
        public string $calleeNumber,
        public CallEventTypeEnum $eventType,
        public Carbon $timestamp,
        public Carbon $createdAt,
        public ?int $duration = null
    ) {
    }

    public static function fromModel(CallEventLog $log): self
    {
        $payload = $log->payload ?? [];

        return new self(
            id: $log->id,
            callId: $log->call_id,
            callerNumber: $payload['caller_number'] ?? '',
            calleeNumber: $payload['callee_number'] ?? '',
            eventType: $log->event_type instanceof CallEventTypeEnum
                ? $log->event_type
                : CallEventTypeEnum::from($log->event_type),
            timestamp: Carbon::parse($payload['timestamp']),
            createdAt: is_int($log->created_at) ? Carbon::createFromTimestamp($log->created_at) : Carbon::createFromTimestamp($log->created_at->timestamp),
            duration: $payload['duration'] ?? null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'call_id' => $this->callId,
            'caller_number' => $this->callerNumber,
            'callee_number' => $this->calleeNumber,
            'event_type' => $this->eventType->value,
            'timestamp' => $this->timestamp->toIso8601String(),
            'duration' => $this->duration,
            'created_at' => $this->createdAt->toIso8601String(),
        ];
    }
}