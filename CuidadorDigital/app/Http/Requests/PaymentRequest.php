<?php

namespace App\Http\Requests;

use App\Support\PaymentData;
use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'card_holder' => ['required', 'string', 'max:120'],
            'card_number' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $digits = preg_replace('/\s+/', '', (string) $value) ?? '';
                    if (! preg_match('/^\d{16}$/', $digits)) {
                        $fail('O número do cartão deve conter exatamente 16 dígitos.');
                    }
                },
            ],
            'card_expiry' => [
                'required',
                'string',
                'regex:/^(0[1-9]|1[0-2])\/\d{2}$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $raw = trim((string) $value);
                    if (! preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $raw)) {
                        return;
                    }

                    $expiry = Carbon::createFromFormat('!m/y', $raw);
                    if (! $expiry || ! $expiry->endOfMonth()->isFuture()) {
                        $fail('O cartão encontra-se expirado.');
                    }
                },
            ],
            'card_cvc' => ['required', 'string', 'regex:/^\d{3}$/'],
        ];
    }

    public function attributes(): array
    {
        return [
            'card_holder' => 'titular do cartão',
            'card_number' => 'número do cartão',
            'card_expiry' => 'validade',
            'card_cvc' => 'código de segurança (CVC)',
        ];
    }

    public function messages(): array
    {
        return [
            'card_holder.required' => 'Indique o nome do titular do cartão.',
            'card_number.required' => 'Indique o número do cartão.',
            'card_expiry.required' => 'Indique a data de validade no formato MM/AA.',
            'card_expiry.regex' => 'A validade deve estar no formato MM/AA (ex.: 11/28).',
            'card_cvc.required' => 'Indique o código CVC de 3 dígitos.',
            'card_cvc.regex' => 'O código CVC deve conter exatamente 3 dígitos.',
        ];
    }

    public function toPaymentData(): PaymentData
    {
        return new PaymentData(
            holder: trim((string) $this->validated('card_holder')),
            number: preg_replace('/\s+/', '', (string) $this->validated('card_number')) ?? '',
            expiry: trim((string) $this->validated('card_expiry')),
            cvc: trim((string) $this->validated('card_cvc')),
            method: 'card',
        );
    }
}
