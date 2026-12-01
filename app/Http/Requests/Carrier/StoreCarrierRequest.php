<?php

namespace App\Http\Requests\Carrier;

use App\Models\Carrier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Carrier::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('carrier_code')) {
            $this->merge([
                'carrier_code' => strtoupper(trim((string) $this->input('carrier_code'))),
            ]);
        }

        $this->merge([
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return self::sharedRules();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function sharedRules(?int $ignoreCarrierId = null): array
    {
        return [
            'carrier_name' => ['required', 'string', 'max:150'],
            'carrier_code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('carriers', 'carrier_code')->ignore($ignoreCarrierId),
            ],
            'contact_person' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
