@props([
    'label',
    'value',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'card border-t-4 border-t-brand-500 p-5']) }}>
    <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">{{ $label }}</p>
    <p class="mt-2 font-display text-2xl font-bold text-ink">{{ $value }}</p>
    @if ($subtitle)
        <p class="mt-1 text-xs text-ink-muted">{{ $subtitle }}</p>
    @endif
</div>
