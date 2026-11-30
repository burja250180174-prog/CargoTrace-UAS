<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exception\StoreExceptionRequest;
use App\Http\Requests\Exception\UpdateExceptionRequest;
use App\Http\Resources\ShipmentExceptionResource;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ExceptionController extends Controller
{
    public function __construct(
        private readonly ExceptionService $exceptionService,
    ) {}

    public function index(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        return response()->json([
            'success' => true,
            'message' => 'Shipment exceptions retrieved successfully.',
            'data' => ShipmentExceptionResource::collection($shipment->exceptions()->get()),
        ]);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): JsonResponse
    {
        $exception = $this->exceptionService->create($shipment, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment exception created.',
            'data' => new ShipmentExceptionResource($exception),
        ], 201);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception): JsonResponse
    {
        $updated = $this->exceptionService->updateStatus($exception, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Exception status updated.',
            'data' => new ShipmentExceptionResource($updated),
        ]);
    }
}
