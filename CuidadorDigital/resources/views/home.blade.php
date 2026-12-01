@extends('layouts.app')

@section('title', 'Alugueres Construção Civil Lda. — Aluguer de Equipamento nos Açores')

@section('full-width')
    @php
        $catalogUrl = route('catalog.index');
        $supportUrl = auth('client')->check()
            ? route('client.rentals.index')
            : route('login');
    @endphp

    {{-- Hero + Rental Search Panel --}}
    <section class="border-b-4 border-brand-500 bg-secondary text-white">
        <div class="mx-auto w-full max-w-[1600px] px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
            <div class="max-w-3xl">
                <p class="inline-block bg-brand-500 px-3 py-1 text-xs font-bold uppercase tracking-widest text-secondary">
                    Frota profissional · São Miguel &amp; Terceira
                </p>
                <h1 class="mt-4 font-display text-3xl font-bold tracking-tight text-white sm:text-5xl">
                    Equipamento de construção pronto para a sua obra.
                </h1>
                <p class="mt-4 text-base text-stone-300 sm:text-lg">
                    Reserve online, consulte disponibilidade em tempo real e receba maquinaria diretamente no estaleiro com assistência técnica incluída.
                </p>
            </div>

            {{-- Rental Search Panel --}}
            <form
                action="{{ $catalogUrl }}"
                method="GET"
                class="mt-8 border border-stone-700 bg-surface p-5 text-ink shadow-xl sm:p-6"
            >
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6">
                    <div class="lg:col-span-2">
                        <label for="hero-q" class="form-label">Equipamento ou palavra-chave</label>
                        <input
                            id="hero-q"
                            name="q"
                            type="text"
                            placeholder="Ex.: Escavadora, Komatsu, Gerador..."
                            class="input mt-1.5"
                        >
                    </div>

                    <div>
                        <label for="hero-category" class="form-label">Categoria</label>
                        <select id="hero-category" name="category" class="input mt-1.5">
                            <option value="">Todas as categorias</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id_category }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="hero-location" class="form-label">Armazém</label>
                        <select id="hero-location" name="location" class="input mt-1.5">
                            <option value="">Todos os armazéns</option>
                            @foreach ($warehouses as $warehouse)
                                <option value="{{ $warehouse->id_location }}">{{ $warehouse->name ?? $warehouse->address }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="hero-from" class="form-label">De</label>
                        <input
                            id="hero-from"
                            name="from"
                            type="date"
                            min="{{ now()->toDateString() }}"
                            class="input mt-1.5"
                        >
                    </div>

                    <div>
                        <label for="hero-until" class="form-label">Até</label>
                        <input
                            id="hero-until"
                            name="until"
                            type="date"
                            min="{{ now()->toDateString() }}"
                            class="input mt-1.5"
                        >
                    </div>
                </div>

                <div class="mt-4 flex flex-col items-stretch justify-between gap-3 border-t border-stone-200 pt-4 sm:flex-row sm:items-center">
                    <p class="text-xs text-ink-muted">
                        Descontos automáticos: <strong class="text-ink">10%</strong> a partir de 7 dias · <strong class="text-ink">25%</strong> a partir de 28 dias.
                    </p>
                    <button type="submit" class="btn btn-primary btn-lg">
                        Pesquisar disponibilidade
                    </button>
                </div>
            </form>
        </div>
    </section>

    {{-- Category Tiles Grid --}}
    <section class="mx-auto w-full max-w-[1600px] px-4 py-12 sm:px-6 lg:px-8">
        <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-end">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Catálogo por tipologia</p>
                <h2 class="mt-1 font-display text-2xl font-bold text-ink">Categorias de equipamento</h2>
            </div>
            <a
                href="{{ $catalogUrl }}"
                class="inline-flex items-center gap-2 border-2 border-secondary bg-surface px-4 py-2 text-sm font-bold text-ink transition-colors hover:border-brand-500 hover:bg-brand-500 hover:text-secondary"
            >
                Ver todo o catálogo →
            </a>
        </div>

        @if ($categories->isNotEmpty())
            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($categories as $category)
                    @php
                        $slug = \Illuminate\Support\Str::slug($category->name);
                        $iconPath = file_exists(public_path("images/categories/{$slug}.svg"))
                            ? asset("images/categories/{$slug}.svg")
                            : asset('images/categories/default.svg');
                    @endphp
                    <a
                        href="{{ route('catalog.category', $category) }}"
                        class="card group flex flex-col items-center p-5 text-center transition-colors hover:border-brand-500 hover:bg-brand-50/40"
                    >
                        <img
                            src="{{ $iconPath }}"
                            alt="{{ $category->name }}"
                            class="h-14 w-14 object-contain transition-transform group-hover:scale-105"
                            loading="lazy"
                        >
                        <h3 class="mt-3 font-display text-sm font-bold text-ink group-hover:text-brand-700">
                            {{ $category->name }}
                        </h3>
                        <p class="mt-1 text-xs text-ink-muted">
                            {{ $category->equipment_count }} {{ $category->equipment_count === 1 ? 'unidade' : 'unidades' }}
                        </p>
                    </a>
                @endforeach
            </div>
        @else
            <div class="mt-6">
                <x-empty-state
                    title="Sem categorias disponíveis"
                    description="As categorias de equipamento aparecerão aqui assim que o catálogo for preenchido."
                />
            </div>
        @endif
    </section>

    {{-- Como funciona (3 steps) --}}
    <section class="border-y border-stone-200 bg-surface py-12">
        <div class="mx-auto w-full max-w-[1600px] px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Processo simples</p>
            <h2 class="mt-1 font-display text-2xl font-bold text-ink">Como funciona</h2>

            <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
                <div class="border-l-4 border-brand-500 bg-accent-50 p-6">
                    <span class="font-display text-3xl font-bold text-brand-600">01</span>
                    <h3 class="mt-2 font-display text-lg font-bold text-ink">Escolha</h3>
                    <p class="mt-2 text-sm text-ink-muted">
                        Pesquise por categoria, armazém e datas para encontrar maquinaria disponível com preços transparentes.
                    </p>
                </div>

                <div class="border-l-4 border-secondary bg-accent-50 p-6">
                    <span class="font-display text-3xl font-bold text-ink">02</span>
                    <h3 class="mt-2 font-display text-lg font-bold text-ink">Reserve e pague</h3>
                    <p class="mt-2 text-sm text-ink-muted">
                        Defina o local da obra, obtenha orçamento imediato com entrega calculada à distância e confirme o pagamento.
                    </p>
                </div>

                <div class="border-l-4 border-brand-500 bg-accent-50 p-6">
                    <span class="font-display text-3xl font-bold text-brand-600">03</span>
                    <h3 class="mt-2 font-display text-lg font-bold text-ink">Receba em obra</h3>
                    <p class="mt-2 text-sm text-ink-muted">
                        Receba o equipamento na obra, prolongue o prazo online se precisar e conte com apoio técnico incluído.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Featured Equipment --}}
    <section class="mx-auto w-full max-w-[1600px] px-4 py-12 sm:px-6 lg:px-8">
        <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-end">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Seleção em destaque</p>
                <h2 class="mt-1 font-display text-2xl font-bold text-ink">Equipamento disponível</h2>
            </div>
            <a
                href="{{ $catalogUrl }}"
                class="inline-flex items-center gap-2 border-2 border-secondary bg-surface px-4 py-2 text-sm font-bold text-ink transition-colors hover:border-brand-500 hover:bg-brand-500 hover:text-secondary"
            >
                Explorar frota completa →
            </a>
        </div>

        @if ($featuredEquipment->isNotEmpty())
            <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($featuredEquipment as $unit)
                    <x-equipment-card
                        :equipment="$unit"
                        :status="$equipmentStatuses[$unit->pin] ?? 'available'"
                    />
                @endforeach
            </div>
        @else
            <div class="mt-6">
                <x-empty-state
                    title="Sem equipamentos em destaque"
                    description="Ainda não existem unidades registadas na frota."
                />
            </div>
        @endif
    </section>

    {{-- CTA Strip: Technical Support --}}
    <section class="mx-auto w-full max-w-[1600px] px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col items-start justify-between gap-6 border-l-8 border-brand-500 bg-secondary px-6 py-8 text-white sm:px-10 md:flex-row md:items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand-400">Incluído em todos os contratos</p>
                <h2 class="mt-1 font-display text-2xl font-bold text-white">Precisa de assistência técnica?</h2>
                <p class="mt-2 max-w-2xl text-sm text-stone-300">
                    Os nossos técnicos deslocam-se diretamente à sua obra sem custos adicionais. Solicite suporte técnico a partir dos seus alugueres ativos.
                </p>
            </div>
            <div class="shrink-0">
                @if (auth('admin')->check())
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-primary btn-lg">
                        Gerir pedidos
                    </a>
                @else
                    <a href="{{ $supportUrl }}" class="btn btn-primary btn-lg">
                        Pedir assistência técnica
                    </a>
                @endif
            </div>
        </div>
    </section>
@endsection
