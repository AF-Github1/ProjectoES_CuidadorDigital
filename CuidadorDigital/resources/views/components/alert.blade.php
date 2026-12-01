@props([
    'type' => 'info',
    'dismissible' => true,
])

@php
    $classes = match ($type) {
        'success' => 'border-status-returned/40 bg-status-returned-bg text-status-returned',
        'error' => 'border-status-overdue/40 bg-status-overdue-bg text-status-overdue',
        'warning' => 'border-status-active/40 bg-status-active-bg text-status-active',
        default => 'border-stone-300 bg-surface text-ink',
    };
@endphp

<div
    data-alert
    role="{{ $type === 'error' ? 'alert' : 'status' }}"
    {{ $attributes->merge(['class' => "flex items-start justify-between gap-4 border-l-4 border px-4 py-3 text-sm {$classes}"]) }}
>
    <div class="font-medium">{{ $slot }}</div>

    @if ($dismissible)
        <button
            type="button"
            data-dismiss-alert
            aria-label="Fechar mensagem"
            class="shrink-0 text-xs font-bold opacity-70 hover:opacity-100"
        >
            ✕
        </button>
    @endif
</div>
