<?php

namespace App\Http\Controllers;

use App\Http\Requests\Carrier\StoreCarrierRequest;
use App\Http\Requests\Carrier\UpdateCarrierRequest;
use App\Models\Carrier;
use App\Services\AuditLogService;
use App\Support\SecurityHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Carrier::class);

        $search = SecurityHelper::sanitizeSearch($request->query('q', ''));
        $statusFilter = $request->query('status', '');

        $query = Carrier::query()->withCount('shipments')->orderBy('carrier_name');

        if (($like = SecurityHelper::likePattern($search)) !== null) {
            $query->where(function ($q) use ($like): void {
                $q->where('carrier_name', 'like', $like)
                    ->orWhere('carrier_code', 'like', $like)
                    ->orWhere('contact_person', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $carriers = $query->paginate(10)->withQueryString();

        return view('carriers.index', [
            'carriers' => $carriers,
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Carrier::class);

        return view('carriers.create');
    }

    public function store(StoreCarrierRequest $request): RedirectResponse
    {
        $carrier = Carrier::create($request->validated());

        $this->auditLogService->record(
            $request->user(),
            'CARRIER_CREATED',
            'Carrier',
            $carrier->id,
            "Created carrier {$carrier->carrier_name} ({$carrier->carrier_code})."
        );

        return redirect()
            ->route('carriers.show', $carrier)
            ->with('status', "Armada pengangkut {$carrier->carrier_name} ({$carrier->carrier_code}) berhasil ditambahkan.");
    }

    public function show(Carrier $carrier): View
    {
        Gate::authorize('view', $carrier);

        $carrier->loadCount('shipments');
        $recentShipments = $carrier->shipments()
            ->with(['customer', 'originLocation', 'destinationLocation'])
            ->latest()
            ->limit(6)
            ->get();

        return view('carriers.show', [
            'carrier' => $carrier,
            'recentShipments' => $recentShipments,
        ]);
    }

    public function edit(Carrier $carrier): View
    {
        Gate::authorize('update', $carrier);

        return view('carriers.edit', [
            'carrier' => $carrier,
        ]);
    }

    public function update(UpdateCarrierRequest $request, Carrier $carrier): RedirectResponse
    {
        $carrier->update($request->validated());

        $this->auditLogService->record(
            $request->user(),
            'CARRIER_UPDATED',
            'Carrier',
            $carrier->id,
            "Updated carrier {$carrier->carrier_name} ({$carrier->carrier_code})."
        );

        return redirect()
            ->route('carriers.show', $carrier)
            ->with('status', "Data armada pengangkut {$carrier->carrier_name} berhasil diperbarui.");
    }

    public function destroy(Request $request, Carrier $carrier): RedirectResponse
    {
        Gate::authorize('delete', $carrier);

        if ($carrier->shipments()->exists()) {
            return back()->withErrors([
                'carrier' => "Tidak dapat menghapus {$carrier->carrier_name} karena masih digunakan oleh pengiriman yang ada.",
            ]);
        }

        $name = $carrier->carrier_name;
        $id = $carrier->id;
        $carrier->delete();

        $this->auditLogService->record(
            $request->user(),
            'CARRIER_DELETED',
            'Carrier',
            $id,
            "Deleted carrier {$name}."
        );

        return redirect()
            ->route('carriers.index')
            ->with('status', "Armada pengangkut {$name} berhasil dihapus.");
    }
}
