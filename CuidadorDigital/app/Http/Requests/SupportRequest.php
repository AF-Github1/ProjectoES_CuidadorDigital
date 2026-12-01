<?php

namespace App\Http\Requests;

use App\Models\RentalRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SupportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rental = $this->route('rental');

        if (! $rental instanceof RentalRecord) {
            return false;
        }

        return Gate::allows('requestSupport', $rental);
    }

    public function rules(): array
    {
        return [
            'support_type' => ['required', 'string', Rule::in(['avaria', 'manutencao', 'operacao', 'outro'])],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'technicians_requested' => ['required', 'integer', 'min:1', 'max:3'],
        ];
    }

    public function attributes(): array
    {
        return [
            'support_type' => 'tipo de assistência',
            'description' => 'descrição do problema',
            'technicians_requested' => 'número de técnicos',
        ];
    }

    public function messages(): array
    {
        return [
            'support_type.required' => 'Selecione o tipo de assistência pretendido.',
            'support_type.in' => 'O tipo de assistência selecionado não é válido.',
            'description.required' => 'Descreva o problema ou o apoio técnico necessário.',
            'description.min' => 'A descrição deve ter pelo menos 10 caracteres.',
            'technicians_requested.required' => 'Indique quantos técnicos solicita.',
            'technicians_requested.min' => 'Deve solicitar pelo menos 1 técnico.',
            'technicians_requested.max' => 'Pode solicitar no máximo 3 técnicos por pedido.',
        ];
    }
}
