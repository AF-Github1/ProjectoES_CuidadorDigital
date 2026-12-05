<?php

namespace App\Http\Requests\Biometric;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMetricConfigRequest extends FormRequest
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
            'metric_type' => ['sometimes', 'required', 'string', 'max:60'],
            'webhook_source' => ['sometimes', 'nullable', 'url', 'max:255'],
            'unit' => ['sometimes', 'required', 'string', 'max:45'],
            'min_limit' => ['sometimes', 'required', 'numeric'],
            'max_limit' => ['sometimes', 'required', 'numeric', 'gt:min_limit'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
