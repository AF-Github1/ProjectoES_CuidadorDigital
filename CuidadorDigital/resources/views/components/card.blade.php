@props([
    'padding' => 'p-6',
])

<div {{ $attributes->merge(['class' => 'card']) }}>
    @isset($header)
        <div class="border-b border-border-subtle px-6 py-4">
            {{ $header }}
        </div>
    @endisset

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-border-subtle bg-canvas px-6 py-4">
            {{ $footer }}
        </div>
    @endisset
</div>
