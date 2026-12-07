<?php

namespace App\Http\Requests\Medication;

use App\Http\Requests\Concerns\NormalizesScheduleInputs;
use Illuminate\Foundation\Http\FormRequest;

class StoreMedicationRequest extends FormRequest
{
    use NormalizesScheduleInputs;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTimesToTake(emptyAsNull: true);

        if ($this->input('week_days') === []) {
            $this->merge(['week_days' => null]);
        }

        if ($this->filled('end_date') && ! $this->filled('start_date')) {
            $this->merge(['start_date' => now()->toDateString()]);
        }

        if ($this->filled('quantity_per_package') && ! $this->filled('total_quantity')) {
            $count = max(1, (int) $this->input('package_count', 1));
            $perPkg = (float) $this->input('quantity_per_package');
            $this->merge(['total_quantity' => round($perPkg * $count, 2)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'dosage_quantity' => ['required', 'numeric', 'gt:0', 'max:9999'],
            'unit_type' => ['required', 'string', 'max:45'],
            'total_quantity' => ['required', 'numeric', 'min:0', 'max:99999'],
            'quantity_per_package' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'package_count' => ['nullable', 'integer', 'min:1', 'max:50'],
            'package_type' => ['nullable', 'string', 'max:45'],
            'package_label' => ['nullable', 'string', 'max:80'],
            'min_quantity' => ['required', 'numeric', 'min:0', 'max:99999'],
            'expiry_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
            'week_days' => ['nullable', 'required_with:times_to_take', 'array'],
            'week_days.*' => ['integer', 'between:0,6'],
            'times_to_take' => ['nullable', 'array'],
            'times_to_take.*' => ['date_format:H:i'],
            'start_date' => ['nullable', 'date', 'after_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }
}
