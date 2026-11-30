<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Carrier\StoreCarrierRequest;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CarrierController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Carrier::class);

        $carriers = Carrier::query()
            ->withCount('shipments')
            ->orderBy('carrier_name')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'message' => 'Carriers retrieved successfully.',
            'data' => CarrierResource::collection($carriers),
            'meta' => [
                'current_page' => $carriers->currentPage(),
                'last_page' => $carriers->lastPage(),
                'per_page' => $carriers->perPage(),
                'total' => $carriers->total(),
            ],
        ]);
    }

    public function store(StoreCarrierRequest $request): JsonResponse
    {
        $carrier = Carrier::create($request->validated());

        $this->auditLogService->record(
            $request->user(),
            'CARRIER_CREATED',
            'Carrier',
            $carrier->id,
            "API created carrier {$carrier->carrier_name} ({$carrier->carrier_code})."
        );

        return response()->json([
            'success' => true,
            'message' => 'Carrier created.',
            'data' => new CarrierResource($carrier),
        ], 201);
    }
}
