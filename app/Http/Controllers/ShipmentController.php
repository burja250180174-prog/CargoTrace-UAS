<?php

namespace App\Http\Controllers;

use App\Http\Requests\Shipment\StoreShipmentRequest;
use App\Http\Requests\Shipment\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ShipmentMapService;
use App\Services\ShipmentService;
use App\Services\WeatherService;
use App\Support\SecurityHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly EtaService $etaService,
        private readonly ShipmentMapService $mapService,
        private readonly WeatherService $weatherService,
    ) {}

    public function index(Request $request): View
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
        $filters['q'] = SecurityHelper::sanitizeSearch($filters['q'] ?? '');

        $requestedPerPage = (int) ($filters['per_page'] ?? 10);
        $perPage = in_array($requestedPerPage, [10, 25, 50], true) ? $requestedPerPage : 10;

        $shipments = $this->shipmentService->paginateForUser($request->user(), $filters, $perPage);

        return view('shipments.index', [
            'shipments' => $shipments,
            'filters' => $filters,
            'perPage' => $perPage,
            'statuses' => Shipment::STATUSES,
            'carriers' => Carrier::orderBy('carrier_name')->get(),
            'locations' => Location::orderBy('location_name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Shipment::class);

        return view('shipments.create', [
            'generatedNumber' => Shipment::generateShipmentNumber(),
            'customers' => User::where('role', User::ROLE_CUSTOMER)->where('is_active', true)->orderBy('name')->get(),
            'carriers' => Carrier::active()->orderBy('carrier_name')->get(),
            'locations' => Location::orderBy('location_name')->get(),
            'statuses' => Shipment::STATUSES,
        ]);
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $shipment = $this->shipmentService->create($request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', "Pengiriman {$shipment->shipment_number} berhasil dibuat.");
    }

    public function show(Shipment $shipment): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'creator',
            'etaUpdatedBy',
            'items',
            'trackingEvents.creator',
            'trackingEvents.location',
            'latestTrackingEvent.location',
            'exceptions.reporter',
            'exceptions.resolver',
        ]);

        $mapData = $this->mapService->buildMapData($shipment);
        $weatherContexts = $this->mapService->resolveShipmentWeatherContexts($shipment, $this->weatherService);

        $allowedNextStatuses = Shipment::ALLOWED_TRANSITIONS[$shipment->current_status] ?? [];

        return view('shipments.show', [
            'shipment' => $shipment,
            'etaAnalysis' => $this->etaService->analyze($shipment),
            'mapData' => $mapData,
            'originWeather' => $weatherContexts['originWeather'],
            'destinationWeather' => $weatherContexts['destinationWeather'],
            'latestTrackingWeather' => $weatherContexts['latestTrackingWeather'],
            'latestValidTrackingEvent' => $weatherContexts['latestValidTrackingEvent'],
            'allowedNextStatuses' => $allowedNextStatuses,
            'locations' => Location::orderBy('location_name')->get(),
            'eventCategories' => TrackingEvent::CATEGORIES,
            'eventTypes' => TrackingEvent::EVENT_TYPES,
            'exceptionTypes' => ShipmentException::TYPES,
            'exceptionSeverities' => ShipmentException::SEVERITIES,
        ]);
    }

    public function edit(Shipment $shipment): View
    {
        Gate::authorize('update', $shipment);

        $shipment->load('items');

        return view('shipments.edit', [
            'shipment' => $shipment,
            'customers' => User::where('role', User::ROLE_CUSTOMER)->orderBy('name')->get(),
            'carriers' => Carrier::orderBy('carrier_name')->get(),
            'locations' => Location::orderBy('location_name')->get(),
            'statuses' => array_values(array_unique(array_merge(
                [$shipment->current_status],
                Shipment::ALLOWED_TRANSITIONS[$shipment->current_status] ?? []
            ))),
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $updated = $this->shipmentService->update($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $updated)
            ->with('status', "Pengiriman {$updated->shipment_number} berhasil diperbarui.");
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $this->shipmentService->delete($shipment, $request->user());

        return redirect()
            ->route('shipments.index')
            ->with('status', "Pengiriman {$number} berhasil dihapus.");
    }
}
