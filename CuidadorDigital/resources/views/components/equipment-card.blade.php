@props([
    'equipment',
    'status' => 'available',
    'from' => null,
    'until' => null,
])

@php
    $slug = \Illuminate\Support\Str::slug($equipment->category?->name ?? 'default');
    $iconPath = file_exists(public_path("images/categories/{$slug}.svg"))
        ? asset("images/categories/{$slug}.svg")
        : asset('images/categories/default.svg');

    $detailParams = ['equipment' => $equipment];
    if ($from && $until) {
        $detailParams['from'] = $from;
        $detailParams['until'] = $until;
    }

    $detailUrl = route('catalog.show', $detailParams);

    $daily = (float) ($equipment->specification?->time_price ?? 0);
    $weekly = round($daily * 7 * 0.90, 2);
@endphp

<article {{ $attributes->merge(['class' => 'card flex flex-col justify-between transition-colors hover:border-brand-500']) }}>
    <div>
        <div class="relative flex h-40 items-center justify-center border-b border-stone-200 bg-accent-100 p-6">
            <img
                src="{{ $iconPath }}"
                alt=""
                class="h-20 w-20 object-contain opacity-85"
                loading="lazy"
            >
            <div class="absolute right-3 top-3">
                <x-badge :status="$status" />
            </div>
        </div>

        <div class="p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">
                {{ $equipment->category?->name ?? 'Equipamento' }}
            </p>
            <h3 class="mt-1 font-display text-base font-bold text-ink">
                <a href="{{ $detailUrl }}" class="hover:text-brand-700">
                    {{ $equipment->name }}
                </a>
            </h3>

            <dl class="mt-3 space-y-1 text-xs text-ink-muted">
                <div class="flex justify-between gap-2">
                    <dt class="shrink-0">PIN:</dt>
                    <dd class="font-mono font-semibold text-ink">{{ $equipment->pin }}</dd>
                </div>
                @if ($equipment->location)
                    <div class="flex justify-between gap-2">
                        <dt class="shrink-0">Armazém:</dt>
                        <dd class="truncate font-medium text-ink">{{ $equipment->location->name ?? $equipment->location->address }}</dd>
                    </div>
                @endif
            </dl>
        </div>
    </div>

    <div class="border-t border-stone-200 bg-accent-50 px-5 py-4">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <div>
                <p class="font-display text-lg font-bold text-ink">
                    <x-price :amount="$daily" suffix="/dia" />
                </p>
                <p class="text-xs text-ink-muted">
                    Semana: <x-price :amount="$weekly" />
                </p>
            </div>

            <a href="{{ $detailUrl }}" class="btn btn-secondary whitespace-nowrap px-3 py-1.5 text-xs">
                Ver detalhes
            </a>
        </div>
    </div>
</article>
