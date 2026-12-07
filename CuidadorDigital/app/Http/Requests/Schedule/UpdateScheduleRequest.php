<?php

namespace App\Http\Requests\Schedule;

use App\Http\Requests\Concerns\NormalizesScheduleInputs;
use App\Models\Schedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class UpdateScheduleRequest extends FormRequest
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
            'label' => ['sometimes', 'nullable', 'string', 'max:100'],
            'medication_ids' => ['sometimes', 'array', 'min:1'],
            'medication_ids.*' => ['integer', 'exists:medications,id'],
            'dose_quantities' => ['sometimes', 'nullable', 'array'],
            'dose_quantities.*' => ['nullable', 'numeric', 'gt:0', 'max:9999'],
            'times_to_take' => ['sometimes', 'array', 'min:1'],
            'times_to_take.*' => ['date_format:H:i'],
            'week_days' => ['sometimes', 'array', 'min:1'],
            'week_days.*' => ['integer', 'between:0,6'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'end_date' => ['sometimes', 'nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validateMedicationsBelongToNucleus($validator),
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['start_date', 'end_date'])) {
                    return;
                }

                /** @var Schedule|null $schedule */
                $schedule = $this->route('schedule');
                $effectiveStart = $this->filled('start_date')
                    ? Carbon::parse((string) $this->input('start_date'))->startOfDay()
                    : $schedule?->start_date?->copy()->startOfDay();
                $effectiveEnd = $this->has('end_date')
                    ? ($this->filled('end_date') ? Carbon::parse((string) $this->input('end_date'))->startOfDay() : null)
                    : $schedule?->end_date?->copy()->startOfDay();

                if ($effectiveStart !== null && $effectiveEnd !== null && $effectiveEnd->lt($effectiveStart)) {
                    $validator->errors()->add('end_date', 'A data de fim deve ser igual ou posterior à data de início.');
                }
            },
        ];
    }
}
