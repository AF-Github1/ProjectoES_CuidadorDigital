@props([
    'id' => 'chart-' . \Illuminate\Support\Str::random(6),
    'config' => [],
    'height' => 'h-72',
    'title' => null,
])

<div {{ $attributes->merge(['class' => 'card p-5']) }}>
    @if ($title)
        <h3 class="mb-4 font-display text-sm font-bold uppercase tracking-wider text-ink">{{ $title }}</h3>
    @endif
    <div class="relative w-full {{ $height }}">
        <canvas id="{{ $id }}" data-chart='@json($config)'></canvas>
    </div>
</div>
