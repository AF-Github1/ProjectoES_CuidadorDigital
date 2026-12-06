<?php

namespace App\Http\Requests\Medication;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmDoseRequest extends FormRequest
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
            'consumed_dose' => ['nullable', 'numeric', 'gt:0', 'max:9999'],
            'confirmed_at' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }
}
