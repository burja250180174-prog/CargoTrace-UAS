<?php

namespace App\Http\Controllers;

use App\Http\Requests\Location\StoreLocationRequest;
use App\Http\Requests\Location\UpdateLocationRequest;
use App\Models\Location;
use App\Services\AuditLogService;
use App\Support\SecurityHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Location::class);

        $search = SecurityHelper::sanitizeSearch($request->query('q', ''));

        $query = Location::query()
            ->withCount(['originShipments', 'destinationShipments'])
            ->orderBy('location_name');

        if (($like = SecurityHelper::likePattern($search)) !== null) {
            $query->where(function ($q) use ($like): void {
                $q->where('location_name', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhere('country', 'like', $like);
            });
        }

        $locations = $query->paginate(10)->withQueryString();

        return view('locations.index', [
            'locations' => $locations,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Location::class);

        return view('locations.create');
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        $location = Location::create($request->validated());

        $this->auditLogService->record(
            $request->user(),
            'LOCATION_CREATED',
            'Location',
            $location->id,
            "Created location {$location->location_name} ({$location->city}, {$location->country})."
        );

        return redirect()
            ->route('locations.show', $location)
            ->with('status', "Lokasi {$location->location_name} berhasil ditambahkan.");
    }

    public function show(Location $location): View
    {
        Gate::authorize('view', $location);

        $location->loadCount(['originShipments', 'destinationShipments']);

        return view('locations.show', [
            'location' => $location,
        ]);
    }

    public function edit(Location $location): View
    {
        Gate::authorize('update', $location);

        return view('locations.edit', [
            'location' => $location,
        ]);
    }

    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        $location->update($request->validated());

        $this->auditLogService->record(
            $request->user(),
            'LOCATION_UPDATED',
            'Location',
            $location->id,
            "Updated location {$location->location_name} ({$location->city}, {$location->country})."
        );

        return redirect()
            ->route('locations.show', $location)
            ->with('status', "Data lokasi {$location->location_name} berhasil diperbarui.");
    }

    public function destroy(Request $request, Location $location): RedirectResponse
    {
        Gate::authorize('delete', $location);

        if ($location->isInUse()) {
            return back()->withErrors([
                'location' => "Tidak dapat menghapus {$location->location_name} karena masih terhubung dengan data pengiriman.",
            ]);
        }

        $name = $location->location_name;
        $id = $location->id;
        $location->delete();

        $this->auditLogService->record(
            $request->user(),
            'LOCATION_DELETED',
            'Location',
            $id,
            "Deleted location {$name}."
        );

        return redirect()
            ->route('locations.index')
            ->with('status', "Lokasi {$name} berhasil dihapus.");
    }
}
