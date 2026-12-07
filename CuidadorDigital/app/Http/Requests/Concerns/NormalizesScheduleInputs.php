<?php

namespace App\Http\Requests\Concerns;

use App\Models\Medication;
use App\Models\Nucleus;
use Illuminate\Validation\Validator;

trait NormalizesScheduleInputs
{
    protected function normalizeTimesToTake(bool $emptyAsNull = false): void
    {
        $rawTimes = $this->input('times_to_take');

        if (is_string($rawTimes)) {
            $parsed = array_values(array_filter(
                array_map('trim', explode(',', $rawTimes)),
                static fn (string $v): bool => $v !== ''
            ));
            $this->merge(['times_to_take' => ($emptyAsNull && $parsed === []) ? null : $parsed]);
        } elseif (is_array($rawTimes)) {
            $filtered = array_values(array_filter(
                array_map(static fn ($v): string => trim((string) $v), $rawTimes),
                static fn (string $v): bool => $v !== ''
            ));
            $this->merge(['times_to_take' => ($emptyAsNull && $filtered === []) ? null : $filtered]);
        }
    }

    protected function validateMedicationsBelongToNucleus(Validator $validator): void
    {
        $routeNucleus = $this->route('nucleus');
        $nucleus = $routeNucleus instanceof Nucleus
            ? $routeNucleus
            : $this->attributes->get('current_nucleus');
        $medicationIds = $this->input('medication_ids');

        if (! $nucleus instanceof Nucleus || ! is_array($medicationIds) || $medicationIds === []) {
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
    }
}
