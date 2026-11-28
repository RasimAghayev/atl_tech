<?php

declare(strict_types=1);

namespace App\Modules\CallEvent\DTOs;

final readonly class KpiResponseDTO
{
    public function __construct(
        public int $totalCalls,
        public int $answeredCalls,
        public int $missedCalls,
        public float $answerRate,
        public float $avgDurationSeconds,
        public int $totalTalkTimeSeconds,
        public array $volumeByHour,
        public array $volumeByDay
    ) {
    }

    public static function fromArray(array $kpis, array $volumeByHour, array $volumeByDay): self
    {
        return new self(
            totalCalls: $kpis['total_calls'] ?? 0,
            answeredCalls: $kpis['answered_calls'] ?? 0,
            missedCalls: $kpis['missed_calls'] ?? 0,
            answerRate: $kpis['answer_rate'] ?? 0.0,
            avgDurationSeconds: $kpis['avg_duration_seconds'] ?? 0.0,
            totalTalkTimeSeconds: $kpis['total_talk_time_seconds'] ?? 0,
            volumeByHour: $volumeByHour,
            volumeByDay: $volumeByDay
        );
    }

    public function toArray(): array
    {
        return [
            'total_calls' => $this->totalCalls,
            'answered_calls' => $this->answeredCalls,
            'missed_calls' => $this->missedCalls,
            'answer_rate' => $this->answerRate,
            'avg_duration_seconds' => $this->avgDurationSeconds,
            'total_talk_time_seconds' => $this->totalTalkTimeSeconds,
            'volume_by_hour' => $this->volumeByHour,
            'volume_by_day' => $this->volumeByDay,
        ];
    }
}