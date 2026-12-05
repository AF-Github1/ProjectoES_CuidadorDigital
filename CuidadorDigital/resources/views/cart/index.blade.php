@extends('layouts.app')

@section('title', 'Carrinho de aluguer — Alugueres Construção Civil Lda.')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Catálogo', 'href' => route('catalog.index')],
        ['label' => 'Carrinho'],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Seleção de equipamento</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                Carrinho de aluguer
            </h1>
        </div>

        @if ($items->isNotEmpty())
            <button type="button" data-modal-open="clear-cart-modal" class="btn btn-ghost btn-sm">
                Limpar carrinho
            </button>
        @endif
    </div>

    @if ($items->isEmpty())
        <x-empty-state
            title="O seu carrinho está vazio"
            description="Explore o nosso catálogo e adicione os equipamentos de construção necessários para a sua obra."
        >
            <x-slot:action>
                <a href="{{ route('catalog.index') }}" class="btn btn-primary btn-lg">
                    Explorar catálogo
                </a>
            </x-slot:action>
        </x-empty-state>
    @else
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                @foreach ($items as $unit)
                    @php
                        $slug = \Illuminate\Support\Str::slug($unit->category?->name ?? 'default');
                        $iconPath = file_exists(public_path("images/categories/{$slug}.svg"))
                            ? asset("images/categories/{$slug}.svg")
                            : asset('images/categories/default.svg');
                        $daily = (float) ($unit->specification?->time_price ?? 0.0);
                    @endphp
                    <article class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-4">
                            <div class="flex h-20 w-20 shrink-0 items-center justify-center border border-stone-200 bg-accent-100 p-3">
                                <img
                                    src="{{ $iconPath }}"
                                    alt=""
                                    class="h-12 w-12 object-contain"
                                >
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">
                                    {{ $unit->category?->name ?? 'Equipamento' }}
                                </p>
                                <h2 class="mt-0.5 font-display text-lg font-bold text-ink">
                                    <a href="{{ route('catalog.show', $unit) }}" class="hover:text-brand-700">
                                        {{ $unit->name }}
                                    </a>
                                </h2>
                                <p class="mt-1 text-xs text-ink-muted">
                                    PIN <span class="font-mono font-semibold text-ink">#{{ $unit->pin }}</span>
                                    @if ($unit->location)
                                        · Armazém: <span class="font-medium text-ink">{{ $unit->location->name ?? $unit->location->address }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-4 border-t border-stone-200 pt-3 sm:flex-col sm:items-end sm:border-t-0 sm:pt-0">
                            <div class="text-left sm:text-right">
                                <p class="font-display text-lg font-bold text-ink">
                                    <x-price :amount="$daily" suffix="/dia" />
                                </p>
                                <p class="text-xs text-ink-muted">Unidade única (PIN)</p>
                            </div>

                            <form method="POST" action="{{ route('cart.remove', $unit) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-ghost btn-sm">
                                    Remover
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach

                <div class="pt-2">
                    <a href="{{ route('catalog.index') }}" class="text-sm font-semibold text-ink underline decoration-brand-500 decoration-2 underline-offset-4 hover:text-brand-700">
                        ← Continuar a explorar o catálogo
                    </a>
                </div>
            </div>

            <aside class="lg:col-span-1">
                <x-card>
                    <x-slot:header>
                        <h2 class="font-display text-lg font-bold text-ink">Resumo do carrinho</h2>
                    </x-slot:header>

                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">Equipamentos selecionados</dt>
                            <dd class="font-semibold text-ink">{{ $items->count() }}</dd>
                        </div>
                        <div class="flex justify-between border-t border-stone-200 pt-3">
                            <dt class="text-ink-muted">Tarifa base diária</dt>
                            <dd class="font-display text-xl font-bold text-ink">
                                <x-price :amount="$dailyTotal" suffix="/dia" />
                            </dd>
                        </div>
                    </dl>

                    @if ($rememberedDates['from'] && $rememberedDates['until'])
                        <p class="mt-4 border-l-2 border-brand-500 bg-accent-50 px-3 py-2 text-xs text-ink-muted">
                            Datas pré-selecionadas:
                            <strong class="text-ink">{{ \Carbon\Carbon::parse($rememberedDates['from'])->format('d/m/Y') }}</strong>
                            a
                            <strong class="text-ink">{{ \Carbon\Carbon::parse($rememberedDates['until'])->format('d/m/Y') }}</strong>.
                        </p>
                    @endif

                    <p class="mt-4 text-xs text-ink-muted">
                        Descontos de duração (10% a partir de 7 dias; 25% a partir de 28 dias) e custos de entrega são calculados no checkout.
                    </p>

                    <div class="mt-6">
                        <a href="{{ route('checkout.create') }}" class="btn btn-primary btn-lg w-full">
                            Avançar para checkout
                        </a>
                    </div>
                </x-card>
            </aside>
        </div>

        <x-modal-confirm
            id="clear-cart-modal"
            title="Limpar carrinho de aluguer"
            message="Tem a certeza que pretende remover todos os equipamentos do carrinho?"
            :action="route('cart.clear')"
            method="DELETE"
            confirm-label="Limpar carrinho"
        />
    @endif
@endsection
