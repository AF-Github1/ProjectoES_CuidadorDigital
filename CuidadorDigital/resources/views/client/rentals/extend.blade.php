@extends('layouts.app')

@section('title', 'Prolongar aluguer #' . $rental->id_record . ' — Alugueres Construção Civil Lda.')

@section('content')
    @php
        $selectedDate = old('new_until', $newUntil ?? $minNewUntil);
    @endphp

    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Os meus alugueres', 'href' => route('client.rentals.index')],
        ['label' => 'Aluguer #' . $rental->id_record, 'href' => route('client.rentals.show', $rental)],
        ['label' => 'Prolongar'],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Extensão de contrato</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                Prolongar aluguer #{{ $rental->id_record }}
            </h1>
            <p class="mt-1 text-sm text-ink-muted">
                Data limite atual: <strong class="text-ink">{{ $rental->max_return_date->format('d/m/Y') }}</strong>
                ({{ $rental->days() }} {{ $rental->days() === 1 ? 'dia' : 'dias' }}).
            </p>
        </div>

        <a href="{{ route('client.rentals.show', $rental) }}" class="text-sm font-semibold text-ink hover:text-brand-700 hover:underline">
            ← Voltar ao aluguer
        </a>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Step 1: Choose New Date & Calculate --}}
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">1. Nova data prevista de devolução</h2>
                </x-slot:header>

                <form method="GET" action="{{ route('client.rentals.extend.create', $rental) }}" class="flex flex-col gap-4 sm:flex-row sm:items-start">
                    <div class="flex-1">
                        <label for="extend-new-until" class="form-label">Nova data de devolução <span class="text-status-overdue" aria-hidden="true">*</span></label>
                        <input
                            id="extend-new-until"
                            name="new_until"
                            type="date"
                            min="{{ $minNewUntil }}"
                            value="{{ $selectedDate }}"
                            required
                            data-sync-target="#extend-hidden-new-until"
                            @if ($quote)
                                data-initial-value="{{ $newUntil }}"
                                data-stale-notice="#extend-stale-notice"
                                data-stale-disable="#extend-submit-btn"
                            @endif
                            class="input mt-1.5 {{ ($errors->has('new_until') || filled($dateError)) ? 'input-error' : '' }}"
                        >
                        @error('new_until')<p class="form-error">{{ $message }}</p>@enderror
                        @if ($dateError)
                            <p class="mt-1 text-xs font-medium text-status-overdue">{{ $dateError }}</p>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-secondary sm:mt-6">
                        Calcular
                    </button>
                </form>

                @if ($quote)
                    <div id="extend-stale-notice" class="mt-4 hidden">
                        <x-alert type="warning" :dismissible="false">
                            A data foi alterada. Clique em <strong>Calcular</strong> para atualizar o orçamento antes de confirmar o prolongamento.
                        </x-alert>
                    </div>
                @endif
            </x-card>

            @if ($conflictMessage)
                <x-alert type="error" :dismissible="false">
                    {{ $conflictMessage }}
                </x-alert>
            @endif

            {{-- Step 2: Quote Breakdown + Dummy Payment Form (when available) --}}
            @if ($quote)
                <x-card>
                    <x-slot:header>
                        <h2 class="font-display text-lg font-bold text-ink">2. Resumo do prolongamento</h2>
                    </x-slot:header>

                    <dl class="space-y-2.5 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">Dias adicionais</dt>
                            <dd class="font-semibold text-ink">
                                +{{ $quote->days }} {{ $quote->days === 1 ? 'dia' : 'dias' }}
                                (total: {{ $rental->days() + $quote->days }} dias)
                            </dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">Nova data limite</dt>
                            <dd class="font-semibold text-ink">
                                {{ \Carbon\Carbon::parse($newUntil)->format('d/m/Y') }}
                            </dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">Subtotal dos dias extra</dt>
                            <dd class="font-medium text-ink"><x-price :amount="$quote->subtotal" /></dd>
                        </div>
                        @if ($quote->discount > 0)
                            <div class="flex justify-between text-status-returned">
                                <dt>Desconto de duração ({{ $discountPercent }}%)</dt>
                                <dd class="font-semibold">-<x-price :amount="$quote->discount" /></dd>
                            </div>
                        @endif
                        <div class="flex justify-between border-t border-stone-200 pt-3 font-display text-xl font-bold text-ink">
                            <dt>Valor adicional a pagar</dt>
                            <dd><x-price :amount="$quote->total" /></dd>
                        </div>
                    </dl>
                </x-card>

                <x-dummy-data-notice />

                <x-card>
                    <x-slot:header>
                        <h2 class="font-display text-lg font-bold text-ink">3. Pagamento simulado do prolongamento</h2>
                    </x-slot:header>

                    <form method="POST" action="{{ route('client.rentals.extend.store', $rental) }}" data-submit-once class="space-y-6">
                        @csrf
                        <input type="hidden" id="extend-hidden-new-until" name="new_until" value="{{ $newUntil }}">

                        @include('payments._dummy-card-fields', [
                            'defaultHolder' => $defaultHolder,
                            'defaultExpiry' => $defaultExpiry,
                        ])

                        <div class="flex flex-col-reverse gap-3 border-t border-stone-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                            <a href="{{ route('client.rentals.show', $rental) }}" class="btn btn-ghost">
                                Cancelar
                            </a>

                            <button type="submit" id="extend-submit-btn" class="btn btn-primary btn-lg">
                                Confirmar prolongamento (<x-price :amount="$quote->total" />)
                            </button>
                        </div>
                    </form>
                </x-card>
            @endif
        </div>

        {{-- Right Column: Rental Context --}}
        <aside class="lg:col-span-1">
            <x-card>
                <x-slot:header>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-lg font-bold text-ink">Aluguer atual</h2>
                        <x-badge :status="$rental->order_status" />
                    </div>
                </x-slot:header>

                <dl class="space-y-2.5 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Início</dt>
                        <dd class="font-semibold text-ink">{{ $rental->rental_date->format('d/m/Y') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Limite atual</dt>
                        <dd class="font-semibold text-ink">{{ $rental->max_return_date->format('d/m/Y') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Valor atual</dt>
                        <dd class="font-semibold text-ink"><x-price :amount="$rental->price ?? 0" /></dd>
                    </div>
                </dl>

                <div class="mt-4 border-t border-stone-200 pt-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Equipamentos incluídos</p>
                    <ul class="mt-2 space-y-2 text-sm">
                        @foreach ($rental->equipment as $unit)
                            <li class="flex justify-between gap-2">
                                <span class="text-ink">{{ $unit->name }}</span>
                                <span class="font-mono text-xs text-ink-muted">#{{ $unit->pin }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </x-card>
        </aside>
    </div>
@endsection
