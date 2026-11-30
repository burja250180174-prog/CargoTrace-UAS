<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CarrierResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'carrier_name' => $this->carrier_name,
            'carrier_code' => $this->carrier_code,
            'contact_person' => $this->contact_person,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'shipments_count' => $this->whenCounted('shipments'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
