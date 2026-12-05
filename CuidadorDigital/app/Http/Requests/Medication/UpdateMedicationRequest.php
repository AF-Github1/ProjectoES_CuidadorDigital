<?php

namespace App\Http\Requests\Medication;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMedicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'dosage_quantity' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:9999'],
            'unit_type' => ['sometimes', 'required', 'string', 'max:45'],
            'total_quantity' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999'],
            'min_quantity' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999'],
            'expiry_date' => ['sometimes', 'nullable', 'date'],
            'opened_at' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
