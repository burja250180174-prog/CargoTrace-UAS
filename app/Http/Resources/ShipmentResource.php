<?php

namespace App\Http\Resources;

use App\Services\EtaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $etaService = app(EtaService::class);
        $etaAnalysis = $etaService->analyze($this->resource);

        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,
            'cargo_type' => $this->cargo_type,
            'weight' => (float) $this->weight,
            'volume' => (float) $this->volume,
            'expected_departure' => $this->expected_departure?->toIso8601String(),
            'expected_arrival' => $this->expected_arrival?->toIso8601String(),
            'estimated_arrival' => ($this->estimated_arrival ?? $this->expected_arrival)?->toIso8601String(),
            'estimated_arrival_at' => ($this->estimated_arrival ?? $this->expected_arrival)?->toIso8601String(),
            'actual_arrival' => $this->actual_arrival?->toIso8601String(),
            'eta_updated_at' => $this->eta_updated_at?->toIso8601String(),
            'eta_updated_by' => $this->eta_updated_by,
            'current_status' => $this->current_status,
            'delay_status' => $etaAnalysis['delay_status'],
            'is_delayed' => (bool) $etaAnalysis['is_delayed'],
            'delay_minutes' => (int) $etaAnalysis['delay_minutes'],
            'delay_duration' => $etaAnalysis['delay_duration_label'],
            'delay_severity' => $etaAnalysis['delay_severity'],
            'delay_reason' => $this->delay_reason,
            'eta_calculation' => [
                'threshold_used' => $etaAnalysis['threshold_used'],
                'explanation' => $etaAnalysis['explanation'],
            ],
            'notes' => $this->notes,
            'customer' => new UserResource($this->whenLoaded('customer')),
            'carrier' => new CarrierResource($this->whenLoaded('carrier')),
            'origin_location' => new LocationResource($this->whenLoaded('originLocation')),
            'destination_location' => new LocationResource($this->whenLoaded('destinationLocation')),
            'items' => $this->whenLoaded('items'),
            'tracking_events' => TrackingEventResource::collection($this->whenLoaded('trackingEvents')),
            'exceptions' => ShipmentExceptionResource::collection($this->whenLoaded('exceptions')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
