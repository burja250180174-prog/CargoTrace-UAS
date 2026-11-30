<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Location\StoreLocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LocationController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Location::class);

        $locations = Location::query()->orderBy('location_name')->paginate(15);

        return response()->json([
            'success' => true,
            'message' => 'Locations retrieved successfully.',
            'data' => LocationResource::collection($locations),
            'meta' => [
                'current_page' => $locations->currentPage(),
                'last_page' => $locations->lastPage(),
                'per_page' => $locations->perPage(),
                'total' => $locations->total(),
            ],
        ]);
    }

    public function store(StoreLocationRequest $request): JsonResponse
    {
        $location = Location::create($request->validated());

        $this->auditLogService->record(
            $request->user(),
            'LOCATION_CREATED',
            'Location',
            $location->id,
            "API created location {$location->location_name}."
        );

        return response()->json([
            'success' => true,
            'message' => 'Location created.',
            'data' => new LocationResource($location),
        ], 201);
    }
}
