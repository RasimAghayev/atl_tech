<?php

declare(strict_types=1);

namespace App\Modules\CallEvent\Services;

use App\Modules\CallEvent\Contracts\CallEventRepositoryInterface;
use App\Modules\CallEvent\DTOs\CallEventQueryDTO;
use App\Modules\CallEvent\DTOs\CallEventResponseDTO;
use App\Modules\CallEvent\DTOs\KpiResponseDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class CallEventQueryService
{
    public function __construct(
        private readonly CallEventRepositoryInterface $repository
    ) {
    }

    public function getPaginated(CallEventQueryDTO $query): LengthAwarePaginator
    {
        $paginator = $this->repository->getPaginated(
            callId: $query->callId,
            callerNumber: $query->callerNumber,
            calleeNumber: $query->calleeNumber,
            eventType: $query->eventType,
            dateFrom: $query->dateFrom,
            dateTo: $query->dateTo,
            minDuration: $query->minDuration,
            maxDuration: $query->maxDuration,
            perPage: $query->perPage,
            page: $query->page,
            sortBy: $query->sortBy,
            sortOrder: $query->sortOrder
        );

        $paginator->getCollection()->transform(fn ($log) => CallEventResponseDTO::fromModel($log)->toArray());

        return $paginator;
    }

    public function getByCallId(string $callId): array
    {
        $logs = $this->repository->getByCallId($callId);

        return array_map(fn ($log) => CallEventResponseDTO::fromModel($log)->toArray(), $logs);
    }

    public function getKpis(?int $dateFrom = null, ?int $dateTo = null): KpiResponseDTO
    {
        $kpis = $this->repository->getKpis($dateFrom, $dateTo);
        $volumeByHour = $this->repository->getVolumeByHour($dateFrom, $dateTo);
        $volumeByDay = $this->repository->getVolumeByDay($dateFrom, $dateTo);

        return KpiResponseDTO::fromArray($kpis, $volumeByHour, $volumeByDay);
    }
}