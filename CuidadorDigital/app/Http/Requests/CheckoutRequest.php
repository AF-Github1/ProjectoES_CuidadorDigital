<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function isCreatingWorksite(): bool
    {
        if ($this->input('destination_mode') === 'pickup') {
            return false;
        }

        if ($this->filled('id_location') && $this->input('destination_mode') !== 'new') {
            return false;
        }

        return $this->input('destination_mode') === 'new'
            || $this->filled('address')
            || $this->filled('municipality')
            || $this->filled('postal_code')
            || $this->filled('worksite_name');
    }

    public function rules(): array
    {
        $clientId = $this->user('client')?->id_user;
        $municipalities = array_keys(config('rentals.municipalities', []));

        $rules = [
            'from' => ['required', 'date', 'after_or_equal:today'],
            'until' => ['required', 'date', 'after_or_equal:from'],
            'destination_mode' => ['nullable', 'string', 'in:pickup,existing,new'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->isCreatingWorksite()) {
            $rules['worksite_name'] = ['nullable', 'string', 'max:120'];
            $rules['address'] = ['required', 'string', 'max:255'];
            $rules['postal_code'] = ['nullable', 'string', 'max:20'];
            $rules['municipality'] = ['required', 'string', Rule::in($municipalities)];
        } else {
            $rules['id_location'] = [
                'nullable',
                'integer',
                Rule::exists('location', 'id_location')
                    ->where('id_user', $clientId)
                    ->where('type', 'worksite'),
            ];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'from' => 'data de início',
            'until' => 'data de devolução',
            'id_location' => 'obra de entrega',
            'worksite_name' => 'nome da obra',
            'address' => 'morada da obra',
            'postal_code' => 'código postal',
            'municipality' => 'concelho',
            'description' => 'observações',
        ];
    }

    public function messages(): array
    {
        return [
            'from.required' => 'Indique a data de início do aluguer.',
            'from.after_or_equal' => 'A data de início deve ser igual ou posterior a hoje.',
            'until.required' => 'Indique a data prevista de devolução.',
            'until.after_or_equal' => 'A data de devolução deve ser igual ou posterior à data de início.',
            'id_location.exists' => 'A obra selecionada não é válida ou não pertence à sua conta.',
            'address.required' => 'Indique a morada da nova obra.',
            'municipality.required' => 'Selecione o concelho da nova obra.',
            'municipality.in' => 'O concelho selecionado não é suportado.',
        ];
    }
}
