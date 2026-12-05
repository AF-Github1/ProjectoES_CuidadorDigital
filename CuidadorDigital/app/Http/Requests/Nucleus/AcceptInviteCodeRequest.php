<?php

namespace App\Http\Requests\Nucleus;

use Illuminate\Foundation\Http\FormRequest;

class AcceptInviteCodeRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:64'],
        ];
    }
}
