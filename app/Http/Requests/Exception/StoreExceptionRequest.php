<?php

namespace App\Http\Requests\Exception;

use App\Models\ShipmentException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ShipmentException::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'shipment_id' => ['nullable', 'integer', 'exists:shipments,id'],
            'exception_type' => ['required', 'string', Rule::in(ShipmentException::TYPES)],
            'severity' => ['required', 'string', Rule::in(ShipmentException::SEVERITIES)],
            'description' => ['required', 'string', 'max:2000'],
            'detected_at' => ['nullable', 'date'],
            'log_tracking_event' => ['nullable', 'boolean'],
        ];
    }
}
