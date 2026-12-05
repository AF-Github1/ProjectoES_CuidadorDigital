<?php

namespace Tests\Feature\Infrastructure;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_app_locale_defaults_to_portuguese(): void
    {
        $this->assertSame('pt', app()->getLocale());
        $this->assertSame('pt', config('app.locale'));
        $this->assertSame('pt', config('app.fallback_locale'));
        $this->assertSame('Europe/Lisbon', config('app.timezone'));
    }

    public function test_validation_messages_render_in_portuguese_for_domain_attributes(): void
    {
        $validator = Validator::make([
            'dosage_quantity' => 0,
            'min_limit' => 100,
            'max_limit' => 50,
            'webhook_source' => 'not-a-url',
            'notification_interval_minutes' => null,
        ], [
            'dosage_quantity' => ['numeric', 'gt:0'],
            'max_limit' => ['numeric', 'gte:min_limit'],
            'webhook_source' => ['url'],
            'notification_interval_minutes' => ['required'],
        ]);

        $this->assertTrue($validator->fails());

        $errors = $validator->errors();

        $this->assertSame(
            'O campo quantidade da dose deve ser superior a 0.',
            $errors->first('dosage_quantity')
        );
        $this->assertSame(
            'O campo limite máximo deve ser superior ou igual a 100.',
            $errors->first('max_limit')
        );
        $this->assertSame(
            'O campo origem do webhook deve ser um URL válido.',
            $errors->first('webhook_source')
        );
        $this->assertSame(
            'O campo intervalo entre notificações é obrigatório.',
            $errors->first('notification_interval_minutes')
        );
    }
}
