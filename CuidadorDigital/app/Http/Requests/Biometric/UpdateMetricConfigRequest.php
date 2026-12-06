<?php

namespace App\Http\Requests\Biometric;

use App\Models\MetricConfig;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            'min_limit' => ['sometimes', 'required', 'numeric', 'between:-99999999.99,99999999.99'],
            'max_limit' => ['sometimes', 'required', 'numeric', 'between:-99999999.99,99999999.99'],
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
                if ($validator->errors()->hasAny(['min_limit', 'max_limit'])) {
                    return;
                }

                /** @var MetricConfig|null $config */
                $config = $this->route('metricConfig');
                $min = $this->has('min_limit') ? (float) $this->input('min_limit') : $config?->min_limit;
                $max = $this->has('max_limit') ? (float) $this->input('max_limit') : $config?->max_limit;

                if ($min !== null && $max !== null && $min >= $max) {
                    $validator->errors()->add('max_limit', 'O limite máximo deve ser superior ao limite mínimo.');
                }
            },
        ];
    }
}
