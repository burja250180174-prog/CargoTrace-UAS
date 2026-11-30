<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\ShipmentMapService;
use App\Services\WeatherService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShipmentMapController extends Controller
{
    public function __construct(
        private readonly ShipmentMapService $mapService,
        private readonly WeatherService $weatherService,
    ) {}

    public function show(Shipment $shipment): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'latestTrackingEvent.location',
            'trackingEvents' => fn ($q) => $q->with('location')->orderBy('occurred_at')->orderBy('id'),
        ]);

        $mapData = $this->mapService->buildMapData($shipment);
        $weatherContexts = $this->mapService->resolveShipmentWeatherContexts($shipment, $this->weatherService);

        return view('shipments.map', [
            'shipment' => $shipment,
            'mapData' => $mapData,
            'originWeather' => $weatherContexts['originWeather'],
            'destinationWeather' => $weatherContexts['destinationWeather'],
            'latestTrackingWeather' => $weatherContexts['latestTrackingWeather'],
            'latestValidTrackingEvent' => $weatherContexts['latestValidTrackingEvent'],
        ]);
    }
}
