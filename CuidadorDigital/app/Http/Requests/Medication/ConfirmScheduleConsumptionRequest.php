<?php

namespace App\Http\Requests\Medication;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmScheduleConsumptionRequest extends FormRequest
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
            'medication_id' => ['nullable', 'integer', 'exists:medications,id'],
            'dose_log_id' => ['nullable', 'integer', 'exists:dose_logs,id'],
            'consumed_dose' => ['nullable', 'numeric', 'gt:0', 'max:9999'],
        ];
    }
}
