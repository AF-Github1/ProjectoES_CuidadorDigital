@props([
    'id' => 'chart-' . \Illuminate\Support\Str::random(6),
    'config' => [],
    'height' => 'h-72',
    'title' => null,
])

<div {{ $attributes->merge(['class' => 'card flex flex-col p-5']) }}>
    @if ($title)
        <h3 class="mb-4 text-base font-semibold text-ink">{{ $title }}</h3>
    @endif
    <div class="relative w-full flex-1 {{ $height }}">
        <canvas
            id="{{ $id }}"
            data-chart="{{ json_encode($config, JSON_THROW_ON_ERROR) }}"
            role="img"
            aria-label="{{ $title ?? 'Gráfico estatístico' }}"
        ></canvas>
    </div>
</div>
