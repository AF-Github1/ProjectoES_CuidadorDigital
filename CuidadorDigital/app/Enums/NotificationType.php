<?php

namespace App\Enums;

enum NotificationType: string
{
    case DoseDue = 'dose_due';
    case DoseReminder = 'dose_reminder';
    case DoseMissed = 'dose_missed';
    case DoseConfirmed = 'dose_confirmed';
    case LowStock = 'low_stock';
    case OutOfStock = 'out_of_stock';
    case MedicationExpired = 'medication_expired';
    case MedicationOpenTooLong = 'medication_open_too_long';
    case IrregularMetric = 'irregular_metric';
    case DeviceOffline = 'device_offline';
    case ChannelFailure = 'channel_failure';

    public function label(): string
    {
        return match ($this) {
            self::DoseDue => 'Hora da medicação',
            self::DoseReminder => 'Lembrete de toma',
            self::DoseMissed => 'Toma em falta',
            self::DoseConfirmed => 'Toma confirmada',
            self::LowStock => 'Stock baixo',
            self::OutOfStock => 'Sem stock',
            self::MedicationExpired => 'Medicamento expirado',
            self::MedicationOpenTooLong => 'Embalagem aberta há mais de 1 ano',
            self::IrregularMetric => 'Métrica irregular',
            self::DeviceOffline => 'Dispositivo sem sinal',
            self::ChannelFailure => 'Falha no canal externo',
        };
    }

    public function isAlert(): bool
    {
        return ! in_array($this, [self::DoseConfirmed, self::DoseDue], true);
    }
}
