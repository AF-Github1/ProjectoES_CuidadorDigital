<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TechnicianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $municipalities = array_keys(config('rentals.municipalities', []));

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'status' => ['required', 'integer', Rule::in([0, 1])],
            'base_name' => ['nullable', 'string', 'max:255'],
            'base_address' => ['required', 'string', 'max:255'],
            'base_postal_code' => ['nullable', 'string', 'max:20'],
            'municipality' => ['nullable', 'string', Rule::in($municipalities)],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_without:municipality'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_without:municipality'],
        ];
    }

    public function coordinates(): array
    {
        if ($this->filled('latitude') && $this->filled('longitude')) {
            return [(float) $this->validated('latitude'), (float) $this->validated('longitude')];
        }

        $municipality = (string) $this->validated('municipality');
        $coords = config("rentals.municipalities.{$municipality}", [37.7412, -25.6756]);

        return [(float) $coords[0], (float) $coords[1]];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Indique o nome do técnico.',
            'phone.required' => 'Indique o telefone do técnico.',
            'base_address.required' => 'Indique a morada da base do técnico.',
            'latitude.required_without' => 'Indique o concelho ou as coordenadas GPS da base.',
            'longitude.required_without' => 'Indique o concelho ou as coordenadas GPS da base.',
        ];
    }
}
