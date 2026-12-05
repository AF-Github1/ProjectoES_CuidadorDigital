<?php

namespace App\Http\Requests\Channel;

use App\Enums\ChannelType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChannelRequest extends FormRequest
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
        $type = $this->input('channel_type');

        $addressRules = ['required', 'string', 'max:255'];
        if ($type === ChannelType::Email->value) {
            $addressRules[] = 'email';
        } elseif (in_array($type, [ChannelType::Webhook->value, ChannelType::Whatsapp->value], true)) {
            $addressRules[] = 'url:http,https';
        }

        return [
            'channel_type' => ['required', Rule::enum(ChannelType::class)],
            'label' => ['nullable', 'string', 'max:80'],
            'address' => $addressRules,
        ];
    }
}
