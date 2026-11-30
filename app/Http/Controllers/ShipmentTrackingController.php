<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tracking\StoreTrackingEventRequest;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\ShipmentTrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShipmentTrackingController extends Controller
{
    public function __construct(
        private readonly ShipmentTrackingService $trackingService,
    ) {}

    public function index(Shipment $shipment): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'trackingEvents.location',
            'trackingEvents.creator',
        ]);

        $latestEvent = $this->trackingService->getLatestEvent($shipment);
        $currentLocation = $this->trackingService->getCurrentLocation($shipment);

        return view('tracking.history', [
            'shipment' => $shipment,
            'latestEvent' => $latestEvent,
            'currentLocation' => $currentLocation,
            'locations' => Location::orderBy('location_name')->get(),
            'allowedNextStatuses' => Shipment::ALLOWED_TRANSITIONS[$shipment->current_status] ?? [],
            'categories' => TrackingEvent::CATEGORIES,
        ]);
    }

    public function store(StoreTrackingEventRequest $request, Shipment $shipment): RedirectResponse
    {
        $event = $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', "Kejadian pelacakan ({$event->statusLabel()} · {$event->categoryLabel()}) berhasil dicatat.");
    }
}
