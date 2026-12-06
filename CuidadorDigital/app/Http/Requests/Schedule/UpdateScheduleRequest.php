<?php

namespace App\Http\Requests\Schedule;

use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\Schedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class UpdateScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $rawTimes = $this->input('times_to_take');

        if (is_string($rawTimes)) {
            $this->merge([
                'times_to_take' => array_values(array_filter(
                    array_map('trim', explode(',', $rawTimes)),
                    static fn (string $v): bool => $v !== ''
                )),
            ]);
        } elseif (is_array($rawTimes)) {
            $this->merge([
                'times_to_take' => array_values(array_filter(
                    array_map(static fn ($v): string => trim((string) $v), $rawTimes),
                    static fn (string $v): bool => $v !== ''
                )),
            ]);
        }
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
            function (Validator $validator): void {
                /** @var Nucleus|null $nucleus */
                $nucleus = $this->attributes->get('current_nucleus');
                $medicationIds = $this->input('medication_ids');

                if ($nucleus === null || ! is_array($medicationIds) || $medicationIds === []) {
                    return;
                }

                $ids = array_values(array_unique(array_map('intval', $medicationIds)));
                $validCount = Medication::query()
                    ->where('nucleus_id', $nucleus->id)
                    ->whereIn('id', $ids)
                    ->count();

                if ($validCount !== count($ids)) {
                    $validator->errors()->add(
                        'medication_ids',
                        'Um ou mais medicamentos selecionados não pertencem a este núcleo.'
                    );
                }
            },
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
