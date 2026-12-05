@props([
    'status' => null,
    'label' => null,
])

@php
    $value = $status instanceof \App\Enums\RentalStatus
        ? $status->value
        : (is_string($status) ? $status : '');

    [$badgeClass, $defaultLabel] = match ($value) {
        'pending_payment' => ['status-pending', 'Pagamento pendente'],
        'pending' => ['status-pending', 'Pendente'],
        'reserved' => ['status-reserved', 'Reservado'],
        'active' => ['status-active', 'Ativo'],
        'approved' => ['status-active', 'Aprovado'],
        'returned', 'completed', 'available' => ['status-returned', $value === 'available' ? 'Disponível' : ($value === 'completed' ? 'Concluído' : 'Devolvido')],
        'cancelled', 'rejected', 'discarded' => ['status-cancelled', match ($value) {
            'rejected' => 'Rejeitado',
            'discarded' => 'Descartado',
            default => 'Cancelado',
        }],
        'overdue', 'maintenance', 'unavailable' => ['status-overdue', match ($value) {
            'maintenance' => 'Em manutenção',
            'unavailable' => 'Indisponível',
            default => 'Em atraso',
        }],
        'rented' => ['status-reserved', 'Alugado'],
        default => ['status-pending', $value !== '' ? ucfirst($value) : '—'],
    };

    if ($status instanceof \App\Enums\RentalStatus) {
        $defaultLabel = $status->label();
    }

    $text = $label ?? ($slot->isNotEmpty() ? $slot : $defaultLabel);
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wide {$badgeClass}"]) }}>
    {{ $text }}
</span>
