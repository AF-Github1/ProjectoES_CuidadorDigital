<?php

namespace App\Http\Requests\Nucleus;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNucleusConfigRequest extends FormRequest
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
            'nucleus_name' => ['sometimes', 'string', 'min:2', 'max:120'],
            'notification_interval_minutes' => ['required', 'integer', 'min:1', 'max:120'],
            'notification_retries' => ['required', 'integer', 'min:1', 'max:10'],
            'device_timeout_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
        ];
    }
}
