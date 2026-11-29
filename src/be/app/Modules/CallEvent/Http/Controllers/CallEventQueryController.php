<?php

declare(strict_types=1);

namespace App\Modules\CallEvent\Http\Controllers;

use App\Modules\CallEvent\DTOs\CallEventQueryDTO;
use App\Modules\CallEvent\Http\Requests\CallEventQueryRequest;
use App\Modules\CallEvent\Services\CallEventQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'CallEvent', description: 'Call event management from SIP server')]
class CallEventQueryController extends Controller
{
    public function __construct(
        private readonly CallEventQueryService $queryService
    ) {}

    #[OA\Get(
        path: '/api/v1/call-events',
        summary: 'List call events with filters and pagination',
        description: 'Returns paginated call events with optional filtering by call_id, phone numbers, event_type, date range, and duration.',
        operationId: 'listCallEvents',
        tags: ['CallEvent'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'call_id',
                in: 'query',
                description: 'Filter by call ID (partial match)',
                schema: new OA\Schema(type: 'string', maxLength: 255)
            ),
            new OA\Parameter(
                name: 'caller_number',
                in: 'query',
                description: 'Filter by caller phone number',
                schema: new OA\Schema(type: 'string', pattern: '^\+?[0-9]{10,15}$')
            ),
            new OA\Parameter(
                name: 'callee_number',
                in: 'query',
                description: 'Filter by callee phone number',
                schema: new OA\Schema(type: 'string', pattern: '^\+?[0-9]{10,15}$')
            ),
            new OA\Parameter(
                name: 'event_type',
                in: 'query',
                description: 'Filter by event type',
                schema: new OA\Schema(type: 'string', enum: ['call_started', 'call_ended', 'call_held', 'call_transferred', 'call_missed', 'call_answered'])
            ),
            new OA\Parameter(
                name: 'date_from',
                in: 'query',
                description: 'Filter events from this Unix timestamp',
                schema: new OA\Schema(type: 'integer', minimum: 0)
            ),
            new OA\Parameter(
                name: 'date_to',
                in: 'query',
                description: 'Filter events to this Unix timestamp',
                schema: new OA\Schema(type: 'integer', minimum: 0)
            ),
            new OA\Parameter(
                name: 'min_duration',
                in: 'query',
                description: 'Filter by minimum duration (seconds)',
                schema: new OA\Schema(type: 'integer', minimum: 0)
            ),
            new OA\Parameter(
                name: 'max_duration',
                in: 'query',
                description: 'Filter by maximum duration (seconds)',
                schema: new OA\Schema(type: 'integer', minimum: 0)
            ),
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                description: 'Items per page (max 100)',
                schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 20)
            ),
            new OA\Parameter(
                name: 'page',
                in: 'query',
                description: 'Page number',
                schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)
            ),
            new OA\Parameter(
                name: 'sort_by',
                in: 'query',
                description: 'Sort column',
                schema: new OA\Schema(type: 'string', enum: ['created_at', 'call_id', 'event_type'], default: 'created_at')
            ),
            new OA\Parameter(
                name: 'sort_order',
                in: 'query',
                description: 'Sort order',
                schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'desc')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Paginated call events',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(ref: '#/components/schemas/CallEventResponse')
                        ),
                        new OA\Property(
                            property: 'meta',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'current_page', type: 'integer'),
                                new OA\Property(property: 'per_page', type: 'integer'),
                                new OA\Property(property: 'total', type: 'integer'),
                                new OA\Property(property: 'last_page', type: 'integer'),
                            ]
                        ),
                        new OA\Property(
                            property: 'links',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'first', type: 'string', nullable: true),
                                new OA\Property(property: 'last', type: 'string', nullable: true),
                                new OA\Property(property: 'prev', type: 'string', nullable: true),
                                new OA\Property(property: 'next', type: 'string', nullable: true),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthorized',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorUnauthenticatedResponse')
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')
            ),
        ]
    )]
    public function index(CallEventQueryRequest $request): JsonResponse
    {
        $query = CallEventQueryDTO::fromArray($request->validated());
        $paginator = $this->queryService->getPaginated($query);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->currentPage() > 1 ? $paginator->url($paginator->currentPage() - 1) : null,
                'next' => $paginator->currentPage() < $paginator->lastPage() ? $paginator->url($paginator->currentPage() + 1) : null,
            ],
        ], 200);
    }

    #[OA\Get(
        path: '/api/v1/call-events/{call_id}',
        summary: 'Get full call journey by call ID',
        description: 'Returns all events for a specific call ID in chronological order.',
        operationId: 'getCallJourney',
        tags: ['CallEvent'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'call_id',
                in: 'path',
                required: true,
                description: 'Call ID',
                schema: new OA\Schema(type: 'string')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Call journey events',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/CallEventResponse')
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Call not found',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorNotFoundResponse')
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthorized',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorUnauthenticatedResponse')
            ),
        ]
    )]
    public function show(string $callId): JsonResponse
    {
        $events = $this->queryService->getByCallId($callId);

        if (empty($events)) {
            return response()->json([
                'error' => 'Call not found.',
            ], 404);
        }

        return response()->json($events, 200);
    }

    #[OA\Get(
        path: '/api/v1/analytics/kpis',
        summary: 'Get call analytics KPIs',
        description: 'Returns key performance indicators: total calls, answered calls, missed calls, answer rate, average duration, total talk time, and volume by hour/day.',
        operationId: 'getKpis',
        tags: ['Analytics'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'date_from',
                in: 'query',
                description: 'Filter from this Unix timestamp',
                schema: new OA\Schema(type: 'integer', minimum: 0)
            ),
            new OA\Parameter(
                name: 'date_to',
                in: 'query',
                description: 'Filter to this Unix timestamp',
                schema: new OA\Schema(type: 'integer', minimum: 0)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Analytics KPIs',
                content: new OA\JsonContent(ref: '#/components/schemas/KpiResponse')
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthorized',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorUnauthenticatedResponse')
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')
            ),
        ]
    )]
    public function kpis(CallEventQueryRequest $request): JsonResponse
    {
        $dateFrom = $request->validated('date_from');
        $dateTo = $request->validated('date_to');

        $kpis = $this->queryService->getKpis(
            $dateFrom !== null ? (int) $dateFrom : null,
            $dateTo !== null ? (int) $dateTo : null,
        );

        return response()->json($kpis->toArray(), 200);
    }
}
