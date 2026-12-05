@extends('layouts.app')

@section('title', 'Pagamento simulado — Aluguer #' . $rental->id_record)

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Os meus alugueres', 'href' => route('client.rentals.index')],
        ['label' => 'Aluguer #' . $rental->id_record, 'href' => route('client.rentals.show', $rental)],
        ['label' => 'Pagamento'],
    ]" />

    <div class="mb-6 border-b border-stone-200 pb-5">
        <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Passo 2 de 2 · Confirmação e pagamento</p>
        <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
            Pagamento do aluguer #{{ $rental->id_record }}
        </h1>
    </div>

    <x-dummy-data-notice class="mb-6" />

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
        {{-- Dummy Payment Form --}}
        <div class="lg:col-span-2">
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">Dados do cartão (simulação)</h2>
                </x-slot:header>

                <form method="POST" action="{{ route('payment.store', $rental) }}" data-submit-once class="space-y-6">
                    @csrf

                    @include('payments._dummy-card-fields', [
                        'defaultHolder' => $defaultHolder,
                        'defaultExpiry' => $defaultExpiry,
                    ])

                    <div class="flex flex-col gap-3 border-t border-stone-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <a href="{{ route('client.rentals.show', $rental) }}" class="text-sm font-semibold text-ink-muted hover:text-ink hover:underline">
                            ← Voltar aos detalhes do aluguer
                        </a>

                        <button type="submit" class="btn btn-primary btn-lg">
                            Confirmar pagamento simulado (<x-price :amount="$rental->price" />)
                        </button>
                    </div>
                </form>
            </x-card>
        </div>

        {{-- Order Summary --}}
        <aside class="lg:col-span-1">
            <x-card>
                <x-slot:header>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-lg font-bold text-ink">Resumo do pedido</h2>
                        <x-badge :status="$rental->order_status" />
                    </div>
                </x-slot:header>

                <dl class="space-y-2.5 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Período</dt>
                        <dd class="font-semibold text-ink">
                            {{ $rental->rental_date->format('d/m/Y') }} → {{ $rental->max_return_date->format('d/m/Y') }}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Duração</dt>
                        <dd class="font-semibold text-ink">
                            {{ $rental->days() }} {{ $rental->days() === 1 ? 'dia' : 'dias' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-ink-muted">Destino</dt>
                        <dd class="text-right font-medium text-ink">
                            {{ $rental->destination ? ($rental->destination->name ?? $rental->destination->address) : 'Levantamento no armazém' }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-4 border-t border-stone-200 pt-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Equipamentos</p>
                    <ul class="mt-2 space-y-2 text-sm">
                        @foreach ($rental->equipment as $unit)
                            <li class="flex justify-between gap-2">
                                <span class="text-ink">{{ $unit->name }}</span>
                                <span class="font-mono text-xs text-ink-muted">#{{ $unit->pin }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <x-slot:footer>
                    <div class="flex items-baseline justify-between">
                        <span class="font-display text-sm font-bold uppercase tracking-wider text-ink-muted">Total a pagar</span>
                        <span class="font-display text-2xl font-bold text-ink">
                            <x-price :amount="$rental->price" />
                        </span>
                    </div>
                </x-slot:footer>
            </x-card>
        </aside>
    </div>
@endsection
