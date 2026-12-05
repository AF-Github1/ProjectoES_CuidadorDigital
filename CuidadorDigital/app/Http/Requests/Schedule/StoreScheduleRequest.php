<?php

namespace App\Http\Requests\Schedule;

use App\Models\Medication;
use App\Models\Nucleus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreScheduleRequest extends FormRequest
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
            function (Validator $validator): void {
                /** @var Nucleus|null $nucleus */
                $routeNucleus = $this->route('nucleus');
                $nucleus = $routeNucleus instanceof Nucleus
                    ? $routeNucleus
                    : $this->attributes->get('current_nucleus');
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
        ];
    }
}
