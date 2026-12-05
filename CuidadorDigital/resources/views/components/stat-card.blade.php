@props([
    'label',
    'value',
    'subtitle' => null,
    'tone' => 'brand',
])

@php
    $valueClass = match ($tone) {
        'warning' => 'text-warning',
        'danger' => 'text-danger',
        default => 'text-ink',
    };
@endphp

<div {{ $attributes->merge(['class' => 'card p-5']) }}>
    <p class="text-xs font-medium text-ink-muted">{{ $label }}</p>
    <p class="mt-1.5 text-2xl font-bold tabular-nums {{ $valueClass }}">{{ $value }}</p>
    @if ($subtitle)
        <p class="mt-1 text-xs text-ink-muted">{{ $subtitle }}</p>
    @endif
</div>
