<?php

namespace App\Http\Requests\Biometric;

use App\Models\Nucleus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            'min_limit' => ['required', 'numeric', 'between:-99999999.99,99999999.99'],
            'max_limit' => ['required', 'numeric', 'between:-99999999.99,99999999.99', 'gt:min_limit'],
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
                $nucleus = $this->route('nucleus') ?? $this->attributes->get('current_nucleus');
                $metricType = $this->input('metric_type');

                if (! $nucleus instanceof Nucleus || ! is_string($metricType) || trim($metricType) === '') {
                    return;
                }

                $needle = mb_strtolower(trim($metricType));
                $exists = $nucleus->metricConfigs()
                    ->get(['metric_type'])
                    ->contains(fn ($config): bool => mb_strtolower($config->metric_type) === $needle);

                if ($exists) {
                    $validator->errors()->add('metric_type', 'Já existe uma métrica com este nome neste núcleo.');
                }
            },
        ];
    }
}
