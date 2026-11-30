<?php

namespace App\Http\Requests\Eta;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEtaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        return $shipment instanceof Shipment
            && ($this->user()?->can('update', $shipment) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'estimated_arrival' => ['required', 'date'],
            'delay_reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
