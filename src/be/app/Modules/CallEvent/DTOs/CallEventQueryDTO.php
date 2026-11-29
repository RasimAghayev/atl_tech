<?php

declare(strict_types=1);

namespace App\Modules\CallEvent\DTOs;

use Carbon\Carbon;

final readonly class CallEventQueryDTO
{
    public function __construct(
        public ?string $callId = null,
        public ?string $callerNumber = null,
        public ?string $calleeNumber = null,
        public ?string $eventType = null,
        public ?int $dateFrom = null,
        public ?int $dateTo = null,
        public ?int $minDuration = null,
        public ?int $maxDuration = null,
        public int $perPage = 20,
        public int $page = 1,
        public string $sortBy = 'created_at',
        public string $sortOrder = 'desc'
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            callId: $data['call_id'] ?? null,
            callerNumber: $data['caller_number'] ?? null,
            calleeNumber: $data['callee_number'] ?? null,
            eventType: $data['event_type'] ?? null,
            dateFrom: self::toIntOrNull($data['date_from'] ?? null),
            dateTo: self::toIntOrNull($data['date_to'] ?? null),
            minDuration: self::toIntOrNull($data['min_duration'] ?? null),
            maxDuration: self::toIntOrNull($data['max_duration'] ?? null),
            perPage: (int) ($data['per_page'] ?? 20),
            page: (int) ($data['page'] ?? 1),
            sortBy: $data['sort_by'] ?? 'created_at',
            sortOrder: $data['sort_order'] ?? 'desc'
        );
    }

    private static function toIntOrNull(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    public function toArray(): array
    {
        return array_filter([
            'call_id' => $this->callId,
            'caller_number' => $this->callerNumber,
            'callee_number' => $this->calleeNumber,
            'event_type' => $this->eventType,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'min_duration' => $this->minDuration,
            'max_duration' => $this->maxDuration,
            'per_page' => $this->perPage,
            'page' => $this->page,
            'sort_by' => $this->sortBy,
            'sort_order' => $this->sortOrder,
        ], fn ($v) => $v !== null);
    }

    public function getDateFromCarbon(): ?Carbon
    {
        return $this->dateFrom ? Carbon::createFromTimestamp($this->dateFrom) : null;
    }

    public function getDateToCarbon(): ?Carbon
    {
        return $this->dateTo ? Carbon::createFromTimestamp($this->dateTo) : null;
    }
}
