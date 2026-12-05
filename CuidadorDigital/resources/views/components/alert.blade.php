@props([
    'type' => 'info',
    'dismissible' => true,
])

@php
    $classes = match ($type) {
        'success' => 'border-brand/30 bg-brand-soft text-brand',
        'error' => 'border-danger-border/40 bg-danger-bg text-danger',
        'warning' => 'border-warning-border/40 bg-warning-bg text-warning',
        default => 'border-border-subtle bg-surface text-ink',
    };
@endphp

<div
    data-alert
    role="{{ $type === 'error' ? 'alert' : 'status' }}"
    {{ $attributes->merge(['class' => "flex items-start justify-between gap-4 rounded-xl border px-4 py-3 text-sm {$classes}"]) }}
>
    <div class="font-medium">{{ $slot }}</div>

    @if ($dismissible)
        <button
            type="button"
            data-dismiss-alert
            aria-label="Fechar mensagem"
            class="shrink-0 rounded-lg px-1 text-xs font-bold opacity-70 hover:opacity-100"
        >
            ✕
        </button>
    @endif
</div>
