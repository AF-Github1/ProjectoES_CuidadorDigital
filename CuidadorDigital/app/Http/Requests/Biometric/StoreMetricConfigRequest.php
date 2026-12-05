<?php

namespace App\Http\Requests\Biometric;

use Illuminate\Foundation\Http\FormRequest;

class StoreMetricConfigRequest extends FormRequest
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
            'metric_type' => ['required', 'string', 'max:60'],
            'webhook_source' => ['nullable', 'url', 'max:255'],
            'unit' => ['required', 'string', 'max:45'],
            'min_limit' => ['required', 'numeric'],
            'max_limit' => ['required', 'numeric', 'gt:min_limit'],
        ];
    }
}
