<?php

namespace App\Http\Controllers;

use App\Http\Requests\Exception\StoreExceptionRequest;
use App\Http\Requests\Exception\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use App\Support\SecurityHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function __construct(
        private readonly ExceptionService $exceptionService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ShipmentException::class);

        $user = $request->user();
        $status = (string) $request->query('status', '');
        $severity = (string) $request->query('severity', '');
        $type = (string) $request->query('type', '');
        $shipmentId = (string) $request->query('shipment_id', '');
        $search = SecurityHelper::sanitizeSearch($request->query('q', ''));

        $query = ShipmentException::query()
            ->with(['shipment.customer', 'reporter', 'resolver'])
            ->orderByDesc('detected_at')
            ->orderByDesc('id');

        if ($user->isCustomer()) {
            $query->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        if (in_array($status, ShipmentException::STATUSES, true)) {
            $query->where('status', $status);
        }

        if (in_array($severity, ShipmentException::SEVERITIES, true)) {
            $query->where('severity', $severity);
        }

        if (in_array($type, ShipmentException::TYPES, true)) {
            $query->where('exception_type', $type);
        }

        if ($shipmentId !== '') {
            $query->where('shipment_id', (int) $shipmentId);
        }

        if (($like = SecurityHelper::likePattern($search)) !== null) {
            $query->where(function ($q) use ($like): void {
                $q->where('description', 'like', $like)
                    ->orWhereHas('shipment', fn ($sq) => $sq->where('shipment_number', 'like', $like));
            });
        }

        $shipmentsQuery = Shipment::query()->orderByDesc('created_at');
        if ($user->isCustomer()) {
            $shipmentsQuery->where('customer_id', $user->id);
        }

        $exceptions = $query->paginate(10)->withQueryString();

        return view('exceptions.index', [
            'exceptions' => $exceptions,
            'shipments' => $shipmentsQuery->get(['id', 'shipment_number']),
            'status' => $status,
            'severity' => $severity,
            'type' => $type,
            'shipmentId' => $shipmentId,
            'search' => $search,
            'types' => ShipmentException::TYPES,
            'severities' => ShipmentException::SEVERITIES,
            'statuses' => ShipmentException::STATUSES,
        ]);
    }

    public function forShipment(Shipment $shipment): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'originLocation',
            'destinationLocation',
            'exceptions.reporter',
            'exceptions.resolver',
        ]);

        return view('exceptions.history', [
            'shipment' => $shipment,
            'exceptions' => $shipment->exceptions,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', ShipmentException::class);

        return view('exceptions.create', [
            'shipments' => Shipment::orderByDesc('created_at')->get(),
            'selectedShipmentId' => $request->query('shipment_id'),
            'types' => ShipmentException::TYPES,
            'severities' => ShipmentException::SEVERITIES,
        ]);
    }

    public function store(StoreExceptionRequest $request, ?Shipment $shipment = null): RedirectResponse
    {
        $validated = $request->validated();
        $targetShipment = $shipment ?? Shipment::findOrFail($validated['shipment_id']);

        $exception = $this->exceptionService->create($targetShipment, $validated, $request->user());

        return redirect()
            ->route('exceptions.show', $exception)
            ->with('status', "Kendala {$exception->typeLabel()} berhasil dicatat pada {$targetShipment->shipment_number}.");
    }

    public function show(ShipmentException $exception): View
    {
        Gate::authorize('view', $exception);

        $exception->load([
            'shipment.customer',
            'shipment.carrier',
            'shipment.originLocation',
            'shipment.destinationLocation',
            'shipment.trackingEvents.creator',
            'shipment.trackingEvents.location',
            'reporter',
            'resolver',
        ]);

        return view('exceptions.show', [
            'exception' => $exception,
            'statuses' => ShipmentException::ALLOWED_TRANSITIONS[$exception->status] ?? ShipmentException::STATUSES,
        ]);
    }

    public function edit(ShipmentException $exception): View
    {
        Gate::authorize('update', $exception);

        $exception->load(['shipment', 'reporter', 'resolver']);

        return view('exceptions.edit', [
            'exception' => $exception,
            'statuses' => ShipmentException::ALLOWED_TRANSITIONS[$exception->status] ?? ShipmentException::STATUSES,
        ]);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception): RedirectResponse
    {
        $updated = $this->exceptionService->updateStatus($exception, $request->validated(), $request->user());

        return redirect()
            ->route('exceptions.show', $updated)
            ->with('status', "Status kendala berhasil diperbarui menjadi {$updated->statusLabel()}.");
    }
}
