<?php

namespace App\Http\Requests\Shipment;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        return $shipment instanceof Shipment
            && ($this->user()?->can('update', $shipment) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('shipment_number')) {
            $this->merge([
                'shipment_number' => strtoupper(trim((string) $this->input('shipment_number'))),
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Shipment $shipment */
        $shipment = $this->route('shipment');

        return [
            'shipment_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('shipments', 'shipment_number')->ignore($shipment->id),
            ],
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', User::ROLE_CUSTOMER),
            ],
            'carrier_id' => ['required', 'integer', 'exists:carriers,id'],
            'origin_location_id' => ['required', 'integer', 'exists:locations,id'],
            'destination_location_id' => ['required', 'integer', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['required', 'string', 'max:100'],
            'weight' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'volume' => ['required', 'numeric', 'min:0.001', 'max:99999999.999'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'current_status' => [
                'nullable',
                'string',
                Rule::in(Shipment::STATUSES),
                function (string $attribute, mixed $value, \Closure $fail) use ($shipment): void {
                    if ($value === null || $value === '' || $value === $shipment->current_status) {
                        return;
                    }
                    if (! $shipment->canTransitionTo((string) $value)) {
                        $fail("Transisi status tidak valid dari {$shipment->current_status} ke {$value}.");
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_name' => ['required', 'string', 'max:150'],
            'items.*.description' => ['required', 'string', 'max:1000'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.unit' => ['required', 'string', 'max:40'],
            'items.*.weight' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'items.*.volume' => ['nullable', 'numeric', 'min:0', 'max:99999999.999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'destination_location_id.different' => 'Lokasi tujuan harus berbeda dengan lokasi asal.',
            'expected_arrival.after' => 'Perkiraan kedatangan harus lebih lambat dari perkiraan keberangkatan.',
            'items.min' => 'Minimal satu item kargo harus dipertahankan pada pengiriman.',
        ];
    }
}
