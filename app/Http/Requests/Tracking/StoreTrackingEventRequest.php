<?php

namespace App\Http\Requests\Tracking;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        if ($shipment instanceof Shipment) {
            return $this->user()?->can('create', [TrackingEvent::class, $shipment]) ?? false;
        }

        return $this->user()?->can('create', TrackingEvent::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $status = $this->input('status') ?: $this->input('status_after_event');
        $category = $this->input('event_category');

        if (! $category) {
            $category = $this->boolean('is_exception')
                ? TrackingEvent::CATEGORY_EXCEPTION
                : TrackingEvent::CATEGORY_NORMAL;
        }

        $this->merge([
            'status' => $status,
            'status_after_event' => $status,
            'event_category' => strtoupper((string) $category),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $hasRouteShipment = $this->route('shipment') instanceof Shipment;

        return [
            'shipment_id' => $hasRouteShipment
                ? ['nullable', 'integer', 'exists:shipments,id']
                : ['required', 'integer', 'exists:shipments,id'],
            'status' => ['required', 'string', Rule::in(Shipment::STATUSES)],
            'status_after_event' => ['nullable', 'string', Rule::in(Shipment::STATUSES)],
            'event_category' => ['required', 'string', Rule::in(TrackingEvent::CATEGORIES)],
            'event_type' => ['nullable', 'string', Rule::in(TrackingEvent::EVENT_TYPES)],
            'occurred_at' => ['required', 'date'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'location_name' => ['nullable', 'string', 'max:150'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'description' => ['required', 'string', 'max:1500'],
            'is_exception' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'latitude.required_with' => 'Garis lintang wajib diisi ketika garis bujur disertakan.',
            'longitude.required_with' => 'Garis bujur wajib diisi ketika garis lintang disertakan.',
            'status.in' => 'Status pengiriman yang dipilih tidak valid.',
            'event_category.in' => 'Kategori pelacakan harus bernilai NORMAL atau EXCEPTION.',
        ];
    }
}
