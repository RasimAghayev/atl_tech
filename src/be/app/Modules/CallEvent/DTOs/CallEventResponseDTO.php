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
    ) {}

    public static function fromModel(CallEventLog|array $log): self
    {
        $payload = $log['payload'] ?? [];
        $createdAt = $log['created_at'];
        $eventType = $log['event_type'];

        return new self(
            id: (int) $log['id'],
            callId: (string) $log['call_id'],
            callerNumber: $payload['caller_number'] ?? '',
            calleeNumber: $payload['callee_number'] ?? '',
            eventType: $eventType instanceof CallEventTypeEnum
                ? $eventType
                : CallEventTypeEnum::from($eventType),
            timestamp: Carbon::parse($payload['timestamp']),
            createdAt: $createdAt instanceof Carbon
                ? $createdAt
                : Carbon::createFromTimestamp((int) $createdAt),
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
