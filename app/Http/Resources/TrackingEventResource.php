<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrackingEventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_id' => $this->shipment_id,
            'status' => $this->effectiveStatus(),
            'event_category' => $this->effectiveCategory(),
            'event_type' => $this->event_type,
            'status_after_event' => $this->effectiveStatus(),
            'occurred_at' => $this->occurred_at?->toIso8601String(),
            'location_id' => $this->location_id,
            'location_name' => $this->resolvedLocationName(),
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'description' => $this->description,
            'is_exception' => $this->isExceptionCategory(),
            'created_by' => $this->created_by,
        ];
    }
}
