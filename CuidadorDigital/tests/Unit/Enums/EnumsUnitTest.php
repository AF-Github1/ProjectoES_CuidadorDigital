<?php

namespace Tests\Unit\Enums;

use App\Enums\ChannelType;
use App\Enums\DeviceStatus;
use App\Enums\DoseStatus;
use App\Enums\MedicationStatus;
use App\Enums\NotificationSeverity;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\NucleusPermission;
use App\Enums\UserRole;
use App\Models\Medication;
use App\Models\MetricConfig;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EnumsUnitTest extends TestCase
{
    public function test_enum_portuguese_labels_and_helpers(): void
    {
        $this->assertSame('Utente', UserRole::Patient->label());
        $this->assertSame('Cuidador', UserRole::Caregiver->label());

        $this->assertSame('Acesso básico', NucleusPermission::Basic->label());
        $this->assertSame('Edição', NucleusPermission::Edit->label());
        $this->assertSame('Administração completa', NucleusPermission::Full->label());

        $this->assertFalse(NucleusPermission::Basic->canEdit());
        $this->assertTrue(NucleusPermission::Edit->canEdit());
        $this->assertTrue(NucleusPermission::Full->canEdit());

        $this->assertFalse(NucleusPermission::Edit->isFull());
        $this->assertTrue(NucleusPermission::Full->isFull());

        $this->assertSame(1, NucleusPermission::Basic->rank());
        $this->assertSame(2, NucleusPermission::Edit->rank());
        $this->assertSame(3, NucleusPermission::Full->rank());

        $this->assertSame('Pendente', DoseStatus::Pending->label());
        $this->assertSame('Tomado', DoseStatus::Confirmed->label());
        $this->assertSame('Não tomado', DoseStatus::Missed->label());

        $this->assertSame('Stock normal', MedicationStatus::Normal->label());
        $this->assertSame('Stock baixo', MedicationStatus::LowStock->label());
        $this->assertSame('Sem stock', MedicationStatus::OutOfStock->label());
        $this->assertSame('Fora de validade', MedicationStatus::Expired->label());

        $this->assertFalse(NotificationType::DoseConfirmed->isAlert());
        $this->assertFalse(NotificationType::DoseDue->isAlert());
        $this->assertTrue(NotificationType::DoseMissed->isAlert());
        $this->assertTrue(NotificationType::LowStock->isAlert());
        $this->assertTrue(NotificationType::IrregularMetric->isAlert());

        $this->assertSame('Por ler', NotificationStatus::Unread->label());
        $this->assertSame('Pendente', NotificationStatus::Pending->label());
        $this->assertSame('Resolvida', NotificationStatus::Resolved->label());

        $this->assertSame('info', NotificationSeverity::Info->value);
        $this->assertSame('warning', NotificationSeverity::Warning->value);
        $this->assertSame('critical', NotificationSeverity::Critical->value);

        $this->assertSame('E-mail', ChannelType::Email->label());
        $this->assertSame('Webhook', ChannelType::Webhook->label());
        $this->assertSame('WhatsApp', ChannelType::Whatsapp->label());

        $this->assertSame('Ligado', DeviceStatus::Online->label());
        $this->assertSame('Sem sinal', DeviceStatus::Offline->label());
        $this->assertSame('Desconhecido', DeviceStatus::Unknown->label());
    }

    public function test_medication_compute_status_logic(): void
    {
        $normal = new Medication([
            'total_quantity' => 20,
            'min_quantity' => 5,
            'expiry_date' => Carbon::now()->addMonths(6),
        ]);
        $this->assertSame(MedicationStatus::Normal, $normal->computeStatus());

        $low = new Medication([
            'total_quantity' => 5,
            'min_quantity' => 5,
            'expiry_date' => Carbon::now()->addMonths(6),
        ]);
        $this->assertSame(MedicationStatus::LowStock, $low->computeStatus());

        $out = new Medication([
            'total_quantity' => 0,
            'min_quantity' => 5,
            'expiry_date' => Carbon::now()->addMonths(6),
        ]);
        $this->assertSame(MedicationStatus::OutOfStock, $out->computeStatus());

        $expired = new Medication([
            'total_quantity' => 20,
            'min_quantity' => 5,
            'expiry_date' => Carbon::now()->subDay(),
        ]);
        $this->assertSame(MedicationStatus::Expired, $expired->computeStatus());
    }

    public function test_metric_config_is_value_irregular(): void
    {
        $config = new MetricConfig([
            'min_limit' => 94.0,
            'max_limit' => 100.0,
        ]);

        $this->assertFalse($config->isValueIrregular(94.0));
        $this->assertFalse($config->isValueIrregular(97.0));
        $this->assertFalse($config->isValueIrregular(100.0));
        $this->assertTrue($config->isValueIrregular(93.9));
        $this->assertTrue($config->isValueIrregular(100.1));
    }
}
