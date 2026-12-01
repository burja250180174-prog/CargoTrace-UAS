<?php

namespace App\Http\Controllers;

use App\Http\Requests\Eta\UpdateEtaRequest;
use App\Http\Requests\Tracking\StoreTrackingEventRequest;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\EtaService;
use App\Services\ShipmentTrackingService;
use App\Support\SecurityHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TrackingEventController extends Controller
{
    public function __construct(
        private readonly ShipmentTrackingService $trackingService,
        private readonly EtaService $etaService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', TrackingEvent::class);

        $user = $request->user();
        $search = SecurityHelper::sanitizeSearch($request->query('q', ''));
        $status = (string) $request->query('status', '');
        $category = (string) $request->query('event_category', '');
        $shipmentId = (string) $request->query('shipment_id', '');

        $query = TrackingEvent::query()
            ->with(['shipment.customer', 'location', 'creator'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');

        if ($user->isCustomer()) {
            $query->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        if (($like = SecurityHelper::likePattern($search)) !== null) {
            $query->where(function ($q) use ($like): void {
                $q->where('description', 'like', $like)
                    ->orWhere('location_name', 'like', $like)
                    ->orWhereHas('shipment', fn ($sq) => $sq->where('shipment_number', 'like', $like));
            });
        }

        if (in_array($status, Shipment::STATUSES, true)) {
            $query->where(function ($q) use ($status): void {
                $q->where('status', $status)
                    ->orWhere(function ($legacy) use ($status): void {
                        $legacy->whereNull('status')->where('status_after_event', $status);
                    });
            });
        }

        if (in_array($category, TrackingEvent::CATEGORIES, true)) {
            $query->where(function ($q) use ($category): void {
                $q->where('event_category', $category)
                    ->orWhere(function ($legacy) use ($category): void {
                        $legacy->whereNull('event_category')
                            ->where('is_exception', $category === TrackingEvent::CATEGORY_EXCEPTION);
                    });
            });
        }

        if ($shipmentId !== '') {
            $query->where('shipment_id', (int) $shipmentId);
        }

        $shipmentsQuery = Shipment::query()->orderByDesc('created_at');
        if ($user->isCustomer()) {
            $shipmentsQuery->where('customer_id', $user->id);
        }

        return view('tracking.index', [
            'events' => $query->paginate(12)->withQueryString(),
            'shipments' => $shipmentsQuery->get(['id', 'shipment_number']),
            'statuses' => Shipment::STATUSES,
            'categories' => TrackingEvent::CATEGORIES,
            'search' => $search,
            'status' => $status,
            'category' => $category,
            'shipmentId' => $shipmentId,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', TrackingEvent::class);

        $shipments = Shipment::query()
            ->with(['originLocation', 'destinationLocation'])
            ->where('current_status', '!=', Shipment::STATUS_DELIVERED)
            ->orderByDesc('created_at')
            ->get();

        $requestedShipmentId = $request->query('shipment_id');
        $selectedTerminalShipment = null;

        if ($requestedShipmentId !== null && $requestedShipmentId !== '') {
            $candidate = Shipment::find((int) $requestedShipmentId);
            if ($candidate && $candidate->isTerminal()) {
                $selectedTerminalShipment = $candidate;
            }
        }

        return view('tracking.create', [
            'shipments' => $shipments,
            'selectedShipmentId' => $requestedShipmentId,
            'selectedTerminalShipment' => $selectedTerminalShipment,
            'locations' => Location::orderBy('location_name')->get(),
            'statuses' => Shipment::STATUSES,
            'categories' => TrackingEvent::CATEGORIES,
            'allowedTransitions' => Shipment::ALLOWED_TRANSITIONS,
        ]);
    }

    public function store(StoreTrackingEventRequest $request, ?Shipment $shipment = null): RedirectResponse
    {
        $validated = $request->validated();
        $targetShipment = $shipment ?? Shipment::findOrFail((int) $validated['shipment_id']);

        $event = $this->trackingService->addEvent($targetShipment, $validated, $request->user());

        return redirect()
            ->route('shipments.show', $targetShipment)
            ->with('status', "Kejadian pelacakan ({$event->statusLabel()} · {$event->categoryLabel()}) berhasil dicatat untuk {$targetShipment->shipment_number}.");
    }

    public function show(TrackingEvent $trackingEvent): View
    {
        Gate::authorize('view', $trackingEvent);

        $trackingEvent->load([
            'shipment.customer',
            'shipment.originLocation',
            'shipment.destinationLocation',
            'location',
            'creator',
        ]);

        return view('tracking.show', [
            'event' => $trackingEvent,
        ]);
    }

    public function updateEta(UpdateEtaRequest $request, Shipment $shipment): RedirectResponse
    {
        $validated = $request->validated();
        $updated = $this->etaService->updateEta(
            $shipment,
            $validated['estimated_arrival'],
            $validated['delay_reason'] ?? null,
            $request->user()
        );

        return redirect()
            ->route('shipments.show', $updated)
            ->with('status', "ETA berhasil diperbarui untuk {$updated->shipment_number} ({$updated->formattedDelayDuration()}).");
    }
}
