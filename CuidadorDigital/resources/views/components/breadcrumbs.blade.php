@props(['items' => []])

@if (count($items) > 0)
    <nav aria-label="Navegação estrutural" {{ $attributes->merge(['class' => 'mb-6 flex flex-wrap items-center gap-2 text-xs font-medium text-ink-muted']) }}>
        @foreach ($items as $index => $item)
            @if ($index > 0)
                <span aria-hidden="true" class="text-stone-400">/</span>
            @endif
            @if (! empty($item['href']) && $index < count($items) - 1)
                <a href="{{ $item['href'] }}" class="hover:text-ink hover:underline">{{ $item['label'] }}</a>
            @else
                <span class="font-semibold text-ink">{{ $item['label'] }}</span>
            @endif
        @endforeach
    </nav>
@endif
