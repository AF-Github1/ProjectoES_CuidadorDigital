<?php

namespace App\Http\Requests\Medication;

use Illuminate\Foundation\Http\FormRequest;

class StoreMedicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $rawTimes = $this->input('times_to_take');

        if (is_string($rawTimes)) {
            $parsed = array_values(array_filter(
                array_map('trim', explode(',', $rawTimes)),
                static fn (string $v): bool => $v !== ''
            ));
            $this->merge(['times_to_take' => $parsed !== [] ? $parsed : null]);
        } elseif (is_array($rawTimes)) {
            $filtered = array_values(array_filter(
                array_map(static fn ($v): string => trim((string) $v), $rawTimes),
                static fn (string $v): bool => $v !== ''
            ));
            $this->merge(['times_to_take' => $filtered !== [] ? $filtered : null]);
        }

        if ($this->input('week_days') === []) {
            $this->merge(['week_days' => null]);
        }

        if ($this->filled('end_date') && ! $this->filled('start_date')) {
            $this->merge(['start_date' => now()->toDateString()]);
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
            'min_quantity' => ['required', 'numeric', 'min:0', 'max:99999'],
            'expiry_date' => ['nullable', 'date'],
            'opened_at' => ['nullable', 'date', 'before_or_equal:today'],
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
