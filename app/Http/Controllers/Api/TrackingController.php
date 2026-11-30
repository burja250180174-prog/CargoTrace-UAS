<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tracking\StoreTrackingEventRequest;
use App\Http\Resources\TrackingEventResource;
use App\Models\Shipment;
use App\Services\ShipmentTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class TrackingController extends Controller
{
    public function __construct(
        private readonly ShipmentTrackingService $trackingService,
    ) {}

    public function index(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $events = $shipment->trackingEvents()->with('location')->get();

        return response()->json([
            'success' => true,
            'message' => 'Tracking events retrieved successfully.',
            'data' => TrackingEventResource::collection($events),
        ]);
    }

    public function store(StoreTrackingEventRequest $request, Shipment $shipment): JsonResponse
    {
        $event = $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Tracking event logged successfully.',
            'data' => new TrackingEventResource($event),
        ], 201);
    }
}
