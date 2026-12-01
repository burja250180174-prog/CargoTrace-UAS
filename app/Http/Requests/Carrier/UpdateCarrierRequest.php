<?php

namespace App\Http\Requests\Carrier;

use App\Models\Carrier;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $carrier = $this->route('carrier');

        return $carrier instanceof Carrier
            && ($this->user()?->can('update', $carrier) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('carrier_code')) {
            $this->merge([
                'carrier_code' => strtoupper(trim((string) $this->input('carrier_code'))),
            ]);
        }

        if ($this->has('is_active')) {
            $this->merge([
                'is_active' => $this->boolean('is_active'),
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Carrier $carrier */
        $carrier = $this->route('carrier');

        $rules = StoreCarrierRequest::sharedRules($carrier->id);
        $rules['is_active'] = ['sometimes', 'boolean'];

        return $rules;
    }
}
