<?php

namespace App\Http\Requests\Schedule;

use App\Http\Requests\Concerns\NormalizesScheduleInputs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreScheduleRequest extends FormRequest
{
    use NormalizesScheduleInputs;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTimesToTake();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:100'],
            'medication_ids' => ['required', 'array', 'min:1'],
            'medication_ids.*' => ['integer', 'exists:medications,id'],
            'dose_quantities' => ['nullable', 'array'],
            'dose_quantities.*' => ['nullable', 'numeric', 'gt:0', 'max:9999'],
            'times_to_take' => ['required', 'array', 'min:1'],
            'times_to_take.*' => ['date_format:H:i'],
            'week_days' => ['required', 'array', 'min:1'],
            'week_days.*' => ['integer', 'between:0,6'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validateMedicationsBelongToNucleus($validator),
        ];
    }
}
