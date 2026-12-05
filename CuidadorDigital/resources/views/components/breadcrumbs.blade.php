@props(['items' => []])

@if (count($items) > 0)
    <nav aria-label="Navegação estrutural" {{ $attributes->merge(['class' => 'mb-6 text-xs font-medium text-ink-muted']) }}>
        <ol class="flex flex-wrap items-center gap-2">
            @foreach ($items as $index => $item)
                <li class="inline-flex items-center gap-2">
                    @if ($index > 0)
                        <span aria-hidden="true" class="text-stone-400">/</span>
                    @endif
                    @if (! empty($item['href']) && $index < count($items) - 1)
                        <a href="{{ $item['href'] }}" class="hover:text-ink hover:underline">{{ $item['label'] }}</a>
                    @else
                        <span aria-current="page" class="font-semibold text-ink">{{ $item['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
