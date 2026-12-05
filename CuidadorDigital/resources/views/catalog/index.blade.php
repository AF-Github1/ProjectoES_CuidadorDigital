@extends('layouts.app')

@section('title', ($activeCategory ? $activeCategory->name . ' — ' : '') . 'Catálogo — Alugueres Construção Civil Lda.')

@section('content')
    @php
        $breadcrumbs = [
            ['label' => 'Início', 'href' => route('home')],
            ['label' => 'Catálogo', 'href' => $activeCategory ? route('catalog.index') : null],
        ];

        if ($activeCategory) {
            $breadcrumbs[] = ['label' => $activeCategory->name];
        }

        $activeFilterCount = collect([
            $filters['q'],
            $filters['category'],
            $filters['location'],
            $filters['from'],
            $filters['until'],
            $filters['sort'],
        ])->filter(fn ($v) => filled($v))->count();

        $hasActiveFilters = $activeFilterCount > 0;
        $hasFilterErrors = $errors->hasAny(['q', 'category', 'location', 'from', 'until']);
    @endphp

    <x-breadcrumbs :items="$breadcrumbs" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">
                Frota disponível para aluguer
            </p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                {{ $activeCategory ? $activeCategory->name : 'Catálogo de equipamento' }}
            </h1>
            @if ($activeCategory?->description)
                <p class="mt-1 max-w-2xl text-sm text-ink-muted">
                    {{ $activeCategory->description }}
                </p>
            @endif
        </div>

        <button
            type="button"
            data-mobile-menu-toggle="catalog-filter-sidebar"
            aria-expanded="{{ $hasFilterErrors ? 'true' : 'false' }}"
            aria-controls="catalog-filter-sidebar"
            class="btn btn-secondary lg:hidden"
        >
            <span>Filtros</span>
            @if ($activeFilterCount > 0)
                <span class="inline-flex min-w-5 items-center justify-center bg-brand-500 px-1.5 py-0.5 text-[11px] font-bold text-secondary">
                    {{ $activeFilterCount }}
                </span>
            @endif
        </button>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-4">
        {{-- Left Filter Sidebar --}}
        <aside id="catalog-filter-sidebar" class="{{ $hasFilterErrors ? '' : 'hidden' }} lg:col-span-1 lg:block">
            <form action="{{ route('catalog.index') }}" method="GET" class="card space-y-6 p-5">
                @if (filled($filters['sort']))
                    <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                @endif

                <div class="flex items-center justify-between border-b border-stone-200 pb-3">
                    <h2 class="font-display text-sm font-bold uppercase tracking-wider text-ink">
                        Filtrar catálogo
                    </h2>
                    @if ($hasActiveFilters)
                        <a href="{{ route('catalog.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">
                            Limpar
                        </a>
                    @endif
                </div>

                {{-- Keyword --}}
                <div>
                    <label for="filter-q" class="form-label">Palavra-chave</label>
                    <input
                        id="filter-q"
                        name="q"
                        type="search"
                        value="{{ old('q', $filters['q']) }}"
                        placeholder="Marca, modelo ou PIN..."
                        class="input mt-1.5 @error('q') input-error @enderror"
                    >
                    @error('q')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                {{-- Category radio list with counts --}}
                <fieldset>
                    <legend class="block text-xs font-semibold uppercase tracking-wider text-ink">
                        Categoria
                    </legend>
                    <div class="mt-2.5 space-y-2 text-sm">
                        <label class="flex cursor-pointer items-center justify-between gap-2 text-ink hover:text-brand-700">
                            <span class="flex items-center gap-2">
                                <input
                                    type="radio"
                                    name="category"
                                    value=""
                                    @checked(empty($filters['category']))
                                    class="h-4 w-4 border-stone-400 text-brand-500 focus:ring-brand-500"
                                >
                                <span>Todas as categorias</span>
                            </span>
                            <span class="text-xs font-medium text-ink-muted">({{ $totalEquipmentCount }})</span>
                        </label>

                        @foreach ($categories as $category)
                            <label class="flex cursor-pointer items-center justify-between gap-2 text-ink hover:text-brand-700">
                                <span class="flex items-center gap-2">
                                    <input
                                        type="radio"
                                        name="category"
                                        value="{{ $category->id_category }}"
                                        @checked((int) $filters['category'] === (int) $category->id_category)
                                        class="h-4 w-4 border-stone-400 text-brand-500 focus:ring-brand-500"
                                    >
                                    <span>{{ $category->name }}</span>
                                </span>
                                <span class="text-xs font-medium text-ink-muted">({{ $category->equipment_count }})</span>
                            </label>
                        @endforeach
                    </div>
                    @error('category')<p class="form-error">{{ $message }}</p>@enderror
                </fieldset>

                {{-- Warehouse select --}}
                <div>
                    <label for="filter-location" class="form-label">Armazém</label>
                    <select
                        id="filter-location"
                        name="location"
                        class="input mt-1.5 @error('location') input-error @enderror"
                    >
                        <option value="">Todos os armazéns</option>
                        @foreach ($warehouses as $warehouse)
                            <option
                                value="{{ $warehouse->id_location }}"
                                @selected((int) $filters['location'] === (int) $warehouse->id_location)
                            >
                                {{ $warehouse->name ?? $warehouse->address }}
                            </option>
                        @endforeach
                    </select>
                    @error('location')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                {{-- Date range --}}
                <div class="space-y-3 border-t border-stone-200 pt-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink">
                        Disponibilidade no período
                    </p>

                    <div>
                        <label for="filter-from" class="form-label">De</label>
                        <input
                            id="filter-from"
                            name="from"
                            type="date"
                            min="{{ now()->toDateString() }}"
                            value="{{ old('from', $filters['from']) }}"
                            class="input mt-1.5 @error('from') input-error @enderror"
                        >
                        @error('from')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="filter-until" class="form-label">Até</label>
                        <input
                            id="filter-until"
                            name="until"
                            type="date"
                            min="{{ now()->toDateString() }}"
                            value="{{ old('until', $filters['until']) }}"
                            class="input mt-1.5 @error('until') input-error @enderror"
                        >
                        @error('until')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Actions --}}
                <div class="flex flex-col gap-2 border-t border-stone-200 pt-4">
                    <button type="submit" class="btn btn-primary w-full">
                        Aplicar
                    </button>
                    @if ($hasActiveFilters)
                        <a href="{{ route('catalog.index') }}" class="btn btn-ghost w-full">
                            Limpar
                        </a>
                    @endif
                </div>
            </form>
        </aside>

        {{-- Main Results Column --}}
        <section class="lg:col-span-3">
            {{-- Results Header --}}
            <div class="mb-5 flex flex-col items-start justify-between gap-4 border border-stone-200 bg-surface px-4 py-3 sm:flex-row sm:items-center">
                <div>
                    <p class="text-sm font-semibold text-ink">
                        {{ $equipment->total() }} {{ $equipment->total() === 1 ? 'equipamento' : 'equipamentos' }}
                    </p>
                    @if ($filters['from'] && $filters['until'])
                        <p class="text-xs text-ink-muted">
                            Disponíveis de
                            <strong class="text-ink">{{ \Carbon\Carbon::parse($filters['from'])->format('d/m/Y') }}</strong>
                            a
                            <strong class="text-ink">{{ \Carbon\Carbon::parse($filters['until'])->format('d/m/Y') }}</strong>
                        </p>
                    @endif
                </div>

                <form action="{{ route('catalog.index') }}" method="GET" class="flex w-full items-center gap-2 sm:w-auto">
                    @foreach (['q', 'category', 'location', 'from', 'until'] as $preserveKey)
                        @if (filled($filters[$preserveKey]))
                            <input type="hidden" name="{{ $preserveKey }}" value="{{ $filters[$preserveKey] }}">
                        @endif
                    @endforeach

                    <label for="catalog-sort" class="shrink-0 text-xs font-semibold uppercase tracking-wider text-ink-muted">
                        Ordenar:
                    </label>
                    <select
                        id="catalog-sort"
                        name="sort"
                        data-auto-submit
                        class="input w-full py-1.5 text-xs sm:w-48"
                    >
                        <option value="" @selected(empty($filters['sort']))>Relevância</option>
                        <option value="price_asc" @selected($filters['sort'] === 'price_asc')>Preço: menor primeiro</option>
                        <option value="price_desc" @selected($filters['sort'] === 'price_desc')>Preço: maior primeiro</option>
                        <option value="name" @selected($filters['sort'] === 'name')>Nome (A–Z)</option>
                    </select>
                    <noscript>
                        <button type="submit" class="btn btn-secondary btn-sm">Aplicar</button>
                    </noscript>
                </form>
            </div>

            {{-- Equipment Grid --}}
            @if ($equipment->isNotEmpty())
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($equipment as $unit)
                        <x-equipment-card
                            :equipment="$unit"
                            :status="$equipmentStatuses[$unit->pin] ?? 'available'"
                            :from="$filters['from']"
                            :until="$filters['until']"
                        />
                    @endforeach
                </div>

                @if ($equipment->hasPages())
                    <div class="mt-8">
                        {{ $equipment->links() }}
                    </div>
                @endif
            @else
                <x-empty-state
                    title="Nenhum equipamento encontrado"
                    description="Não encontrámos equipamentos que correspondam aos critérios selecionados. Tente ajustar os filtros ou escolher outro período."
                >
                    <x-slot:action>
                        <a href="{{ route('catalog.index') }}" class="btn btn-primary">
                            Limpar filtros
                        </a>
                    </x-slot:action>
                </x-empty-state>
            @endif
        </section>
    </div>
@endsection
