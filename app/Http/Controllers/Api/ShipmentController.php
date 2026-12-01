<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Eta\UpdateEtaRequest;
use App\Http\Requests\Shipment\StoreShipmentRequest;
use App\Http\Requests\Shipment\UpdateShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly EtaService $etaService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Shipment::class);

        $filters = $request->only([
            'q',
            'status',
            'carrier_id',
            'origin_location_id',
            'destination_location_id',
            'delay_status',
            'date_from',
            'date_to',
            'sort_by',
            'sort_dir',
            'per_page',
        ]);

        $shipments = $this->shipmentService->paginateForUser($request->user(), $filters, 15);

        return response()->json([
            'success' => true,
            'message' => 'Shipments retrieved successfully.',
            'data' => ShipmentResource::collection($shipments),
            'meta' => [
                'current_page' => $shipments->currentPage(),
                'last_page' => $shipments->lastPage(),
                'per_page' => $shipments->perPage(),
                'total' => $shipments->total(),
            ],
        ]);
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        $shipment = $this->shipmentService->create($request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment created successfully.',
            'data' => new ShipmentResource($shipment),
        ], 201);
    }

    public function show(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents.location',
            'exceptions',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Shipment retrieved successfully.',
            'data' => new ShipmentResource($shipment),
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): JsonResponse
    {
        if ($request->filled('current_status') && $request->input('current_status') !== $shipment->current_status) {
            throw ValidationException::withMessages([
                'current_status' => 'Lifecycle status transitions must be performed via POST /api/shipments/{id}/tracking.',
            ]);
        }

        $validated = $request->validated();
        unset($validated['current_status']);

        $updated = $this->shipmentService->update($shipment, $validated, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment updated successfully.',
            'data' => new ShipmentResource($updated),
        ]);
    }

    public function updateEta(UpdateEtaRequest $request, Shipment $shipment): JsonResponse
    {
        $validated = $request->validated();
        $updated = $this->etaService->updateEta(
            $shipment,
            $validated['estimated_arrival'],
            $validated['delay_reason'] ?? null,
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Shipment ETA updated successfully.',
            'data' => new ShipmentResource($updated),
        ]);
    }

    public function destroy(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('delete', $shipment);

        $this->shipmentService->delete($shipment, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment deleted successfully.',
        ]);
    }
}
