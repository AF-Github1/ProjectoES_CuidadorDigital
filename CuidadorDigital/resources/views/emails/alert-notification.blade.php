<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Alerta — Cuidador Digital</title>
</head>
<body style="font-family: Inter, Arial, sans-serif; background-color: #F8FAFB; color: #0F172A; margin: 0; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; padding: 28px;">
        <p style="margin: 0; font-size: 13px; font-weight: 700; color: #0F766E; text-transform: uppercase; letter-spacing: 0.05em;">
            Cuidador Digital · {{ $nucleus->name }}
        </p>

        @php
            $badgeBg = match ($notification->severity->value) {
                'critical' => '#FEECEC',
                'warning' => '#FEF7E6',
                default => '#E6F5F2',
            };
            $badgeColor = match ($notification->severity->value) {
                'critical' => '#B91C1C',
                'warning' => '#B45309',
                default => '#0F766E',
            };
        @endphp

        <div style="margin-top: 16px;">
            <span style="display: inline-block; background-color: {{ $badgeBg }}; color: {{ $badgeColor }}; font-size: 12px; font-weight: 700; padding: 4px 12px; border-radius: 9999px;">
                {{ $notification->event_type->label() }}
            </span>
        </div>

        <h1 style="margin: 16px 0 8px; font-size: 20px; line-height: 1.4; color: #0F172A;">
            {{ $notification->message }}
        </h1>

        <p style="margin: 0 0 24px; font-size: 13px; color: #64748B;">
            Ocorrido em {{ $notification->occurred_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i') }}
        </p>

        <a
            href="{{ $appUrl }}"
            style="display: inline-block; background-color: #0F766E; color: #FFFFFF; text-decoration: none; font-size: 14px; font-weight: 600; padding: 12px 20px; border-radius: 12px;"
        >
            Abrir Cuidador Digital
        </a>
    </div>
</body>
</html>
