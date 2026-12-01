@extends('layouts.app')

@section('title', 'Checkout — Alugueres Construção Civil Lda.')

@section('content')
    @php
        $currentMode = old('destination_mode', $destinationMode);
        $currentFrom = old('from', $from);
        $currentUntil = old('until', $until);
        $currentLocationId = old('id_location', $selectedLocationId);
        $currentMunicipality = old('municipality', $municipality);
    @endphp

    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Carrinho', 'href' => route('cart.index')],
        ['label' => 'Checkout'],
    ]" />

    <div class="mb-6 border-b border-stone-200 pb-5">
        <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Passo 1 de 2 · Datas e entrega</p>
        <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
            Finalizar reserva
        </h1>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <form method="POST" action="{{ route('checkout.store') }}" class="space-y-6">
                @csrf

                {{-- Dates --}}
                <x-card>
                    <x-slot:header>
                        <h2 class="font-display text-lg font-bold text-ink">1. Período de aluguer</h2>
                    </x-slot:header>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="checkout-from" class="form-label">Data de início <span class="text-status-overdue" aria-hidden="true">*</span></label>
                            <input
                                id="checkout-from"
                                name="from"
                                type="date"
                                min="{{ now()->toDateString() }}"
                                value="{{ $currentFrom }}"
                                required
                                class="input mt-1.5 @error('from') input-error @enderror"
                            >
                            @error('from')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="checkout-until" class="form-label">Data prevista de devolução <span class="text-status-overdue" aria-hidden="true">*</span></label>
                            <input
                                id="checkout-until"
                                name="until"
                                type="date"
                                min="{{ now()->toDateString() }}"
                                value="{{ $currentUntil }}"
                                required
                                class="input mt-1.5 @error('until') input-error @enderror"
                            >
                            @error('until')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </x-card>

                {{-- Destination / Worksite --}}
                <x-card>
                    <x-slot:header>
                        <h2 class="font-display text-lg font-bold text-ink">2. Entrega ou levantamento</h2>
                    </x-slot:header>

                    <div class="space-y-5">
                        {{-- Option A: Pickup --}}
                        <label class="flex cursor-pointer items-start gap-3 border border-stone-200 p-4 hover:border-brand-500">
                            <input
                                type="radio"
                                name="destination_mode"
                                value="pickup"
                                @checked($currentMode === 'pickup')
                                class="mt-1 h-4 w-4 border-stone-400 text-brand-500 focus:ring-brand-500"
                            >
                            <span>
                                <span class="block text-sm font-bold text-ink">Levantamento no armazém</span>
                                <span class="block text-xs text-ink-muted">
                                    Sem taxa de transporte. Levanta o equipamento diretamente no armazém onde se encontra.
                                </span>
                            </span>
                        </label>

                        {{-- Option B: Existing worksite --}}
                        <div class="border border-stone-200 p-4">
                            <label class="flex cursor-pointer items-start gap-3">
                                <input
                                    type="radio"
                                    name="destination_mode"
                                    value="existing"
                                    @checked($currentMode === 'existing')
                                    class="mt-1 h-4 w-4 border-stone-400 text-brand-500 focus:ring-brand-500"
                                >
                                <span class="flex-1">
                                    <span class="block text-sm font-bold text-ink">Entregar numa das minhas obras</span>
                                    <span class="block text-xs text-ink-muted">
                                        Escolha uma obra guardada na sua conta.
                                    </span>
                                </span>
                            </label>

                            <div class="mt-3 pl-7">
                                <label for="checkout-worksite" class="form-label">Obra guardada</label>
                                <select
                                    id="checkout-worksite"
                                    name="id_location"
                                    class="input mt-1.5 @error('id_location') input-error @enderror"
                                >
                                    <option value="">— Selecione uma obra —</option>
                                    @foreach ($worksites as $worksite)
                                        <option
                                            value="{{ $worksite->id_location }}"
                                            @selected((string) $currentLocationId === (string) $worksite->id_location)
                                        >
                                            {{ $worksite->name }} — {{ $worksite->address }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('id_location')<p class="form-error">{{ $message }}</p>@enderror

                                @if ($worksites->isEmpty())
                                    <p class="mt-1.5 text-xs text-ink-muted">
                                        Ainda não tem obras guardadas. Pode criar uma abaixo ou em
                                        <a href="{{ route('client.worksites.create') }}" class="font-semibold text-brand-700 hover:underline">As minhas obras</a>.
                                    </p>
                                @endif
                            </div>
                        </div>

                        {{-- Option C: Inline new worksite --}}
                        <div class="border border-stone-200 p-4">
                            <label class="flex cursor-pointer items-start gap-3">
                                <input
                                    type="radio"
                                    name="destination_mode"
                                    value="new"
                                    @checked($currentMode === 'new')
                                    class="mt-1 h-4 w-4 border-stone-400 text-brand-500 focus:ring-brand-500"
                                >
                                <span class="flex-1">
                                    <span class="block text-sm font-bold text-ink">Nova obra</span>
                                    <span class="block text-xs text-ink-muted">
                                        Registe um novo local de obra (guardado na sua conta para futuros alugueres).
                                    </span>
                                </span>
                            </label>

                            <div class="mt-4 grid grid-cols-1 gap-4 pl-7 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label for="checkout-worksite-name" class="form-label">Nome da obra</label>
                                    <input
                                        id="checkout-worksite-name"
                                        name="worksite_name"
                                        type="text"
                                        value="{{ old('worksite_name', request('worksite_name')) }}"
                                        placeholder="Ex.: Obra Residencial Laranjeiras"
                                        class="input mt-1.5 @error('worksite_name') input-error @enderror"
                                    >
                                    @error('worksite_name')<p class="form-error">{{ $message }}</p>@enderror
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="checkout-address" class="form-label">Morada da obra</label>
                                    <input
                                        id="checkout-address"
                                        name="address"
                                        type="text"
                                        value="{{ old('address', request('address')) }}"
                                        placeholder="Rua, número ou zona"
                                        class="input mt-1.5 @error('address') input-error @enderror"
                                    >
                                    @error('address')<p class="form-error">{{ $message }}</p>@enderror
                                </div>

                                <div>
                                    <label for="checkout-postal-code" class="form-label">Código postal</label>
                                    <input
                                        id="checkout-postal-code"
                                        name="postal_code"
                                        type="text"
                                        value="{{ old('postal_code', request('postal_code')) }}"
                                        placeholder="9500-000"
                                        class="input mt-1.5 @error('postal_code') input-error @enderror"
                                    >
                                    @error('postal_code')<p class="form-error">{{ $message }}</p>@enderror
                                </div>

                                <div>
                                    <label for="checkout-municipality" class="form-label">Concelho</label>
                                    <select
                                        id="checkout-municipality"
                                        name="municipality"
                                        class="input mt-1.5 @error('municipality') input-error @enderror"
                                    >
                                        <option value="">— Selecione o concelho —</option>
                                        @foreach ($municipalities as $mun)
                                            <option value="{{ $mun }}" @selected($currentMunicipality === $mun)>
                                                {{ $mun }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('municipality')<p class="form-error">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </x-card>

                {{-- Notes --}}
                <x-card>
                    <x-slot:header>
                        <h2 class="font-display text-lg font-bold text-ink">3. Observações (opcional)</h2>
                    </x-slot:header>

                    <label for="checkout-description" class="form-label">Notas para a entrega ou contrato</label>
                    <textarea
                        id="checkout-description"
                        name="description"
                        rows="3"
                        placeholder="Indicações de acesso ao estaleiro, contacto no local..."
                        class="input mt-1.5"
                    >{{ old('description', request('description')) }}</textarea>
                    @error('description')<p class="form-error">{{ $message }}</p>@enderror
                </x-card>

                {{-- Actions: Preview Quote (GET) & Confirm Reservation (POST) --}}
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <button
                        type="submit"
                        formaction="{{ route('checkout.create') }}"
                        formmethod="GET"
                        formnovalidate
                        class="btn btn-secondary"
                    >
                        Calcular preço
                    </button>

                    <button type="submit" class="btn btn-primary btn-lg">
                        Criar reserva e ir para pagamento
                    </button>
                </div>
            </form>
        </div>

        {{-- Right Column: Cart Items + Live Quote Preview --}}
        <aside class="space-y-6 lg:col-span-1">
            <x-card>
                <x-slot:header>
                    <div class="flex items-center justify-between">
                        <h2 class="font-display text-lg font-bold text-ink">
                            Equipamentos ({{ $items->count() }})
                        </h2>
                        <a href="{{ route('cart.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">
                            Editar
                        </a>
                    </div>
                </x-slot:header>

                <ul class="divide-y divide-stone-200 text-sm">
                    @foreach ($items as $unit)
                        <li class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div>
                                <p class="font-semibold text-ink">{{ $unit->name }}</p>
                                <p class="text-xs text-ink-muted">
                                    PIN #{{ $unit->pin }} · {{ $unit->location?->name ?? 'Armazém' }}
                                </p>
                            </div>
                            <span class="shrink-0 font-semibold text-ink">
                                <x-price :amount="$unit->daily_price" suffix="/dia" />
                            </span>
                        </li>
                    @endforeach
                </ul>
            </x-card>

            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">Orçamento</h2>
                </x-slot:header>

                @if ($quoteError)
                    <x-alert type="error" :dismissible="false">
                        {{ $quoteError }}
                    </x-alert>
                @elseif ($quote)
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">Duração</dt>
                            <dd class="font-semibold text-ink">
                                {{ $quote->days }} {{ $quote->days === 1 ? 'dia' : 'dias' }}
                            </dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">Subtotal</dt>
                            <dd class="font-medium text-ink">
                                <x-price :amount="$quote->subtotal" />
                            </dd>
                        </div>
                        @if ($quote->discount > 0)
                            <div class="flex justify-between text-status-returned">
                                <dt>Desconto de duração</dt>
                                <dd class="font-semibold">
                                    -<x-price :amount="$quote->discount" />
                                </dd>
                            </div>
                        @endif
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">Entrega</dt>
                            <dd class="font-medium text-ink">
                                @if ($quote->delivery > 0)
                                    <x-price :amount="$quote->delivery" />
                                @else
                                    Grátis (levantamento)
                                @endif
                            </dd>
                        </div>
                        <div class="flex justify-between border-t border-stone-200 pt-3 font-display text-xl font-bold text-ink">
                            <dt>Total</dt>
                            <dd>
                                <x-price :amount="$quote->total" />
                            </dd>
                        </div>
                    </dl>
                @else
                    <p class="text-sm text-ink-muted">
                        Selecione as datas e a opção de entrega e clique em <strong class="text-ink">Calcular preço</strong> para pré-visualizar o valor total com descontos e transporte.
                    </p>
                @endif
            </x-card>
        </aside>
    </div>
@endsection
