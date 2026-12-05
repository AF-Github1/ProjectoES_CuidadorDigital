<?php

namespace App\Http\Requests\Biometric;

use Illuminate\Foundation\Http\FormRequest;

class IngestMetricReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'metric_config_id' => ['nullable', 'integer', 'exists:metric_configs,id'],
            'metric_type' => ['required_without:metric_config_id', 'nullable', 'string', 'max:60'],
            'value' => ['required', 'numeric'],
            'recorded_at' => ['nullable', 'date'],
        ];
    }
}
