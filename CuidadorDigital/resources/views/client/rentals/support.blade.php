@extends('layouts.app')

@section('title', 'Pedir assistência técnica — Aluguer #' . $rental->id_record)

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Os meus alugueres', 'href' => route('client.rentals.index')],
        ['label' => 'Aluguer #' . $rental->id_record, 'href' => route('client.rentals.show', $rental)],
        ['label' => 'Assistência técnica'],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Apoio em obra</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                Pedir assistência técnica — Aluguer #{{ $rental->id_record }}
            </h1>
        </div>

        <a href="{{ route('client.rentals.show', $rental) }}" class="text-sm font-semibold text-ink hover:text-brand-700 hover:underline">
            ← Voltar ao aluguer
        </a>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-alert type="info" :dismissible="false">
                O custo da assistência está incluído no contrato.
            </x-alert>

            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">Detalhes do pedido</h2>
                </x-slot:header>

                <form method="POST" action="{{ route('client.rentals.support.store', $rental) }}" class="space-y-5">
                    @csrf

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="support-type" class="form-label">Tipo de assistência <span class="text-status-overdue" aria-hidden="true">*</span></label>
                            <select
                                id="support-type"
                                name="support_type"
                                required
                                class="input mt-1.5 @error('support_type') input-error @enderror"
                            >
                                @foreach ($supportTypes as $value => $label)
                                    <option value="{{ $value }}" @selected(old('support_type', 'avaria') === $value)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('support_type')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="support-technicians" class="form-label">Técnicos pretendidos <span class="text-status-overdue" aria-hidden="true">*</span></label>
                            <select
                                id="support-technicians"
                                name="technicians_requested"
                                required
                                class="input mt-1.5 @error('technicians_requested') input-error @enderror"
                            >
                                @foreach ([1 => '1 técnico', 2 => '2 técnicos', 3 => '3 técnicos'] as $count => $label)
                                    <option value="{{ $count }}" @selected((int) old('technicians_requested', 1) === $count)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('technicians_requested')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div>
                        <label for="support-description" class="form-label">Descrição do problema ou pedido <span class="text-status-overdue" aria-hidden="true">*</span></label>
                        <textarea
                            id="support-description"
                            name="description"
                            rows="5"
                            placeholder="Descreva o problema detetado, sintomas ou tipo de apoio necessário na obra (mínimo 10 caracteres)..."
                            required
                            class="input mt-1.5 @error('description') input-error @enderror"
                        >{{ old('description') }}</textarea>
                        @error('description')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-stone-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <a href="{{ route('client.rentals.show', $rental) }}" class="btn btn-ghost">
                            Cancelar
                        </a>

                        <button type="submit" class="btn btn-primary btn-lg">
                            Submeter pedido de assistência
                        </button>
                    </div>
                </form>
            </x-card>
        </div>

        <aside class="lg:col-span-1">
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">Contexto da obra</h2>
                </x-slot:header>

                <dl class="space-y-2.5 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-ink-muted">Local</dt>
                        <dd class="text-right font-semibold text-ink">
                            {{ $rental->destination ? ($rental->destination->name ?? $rental->destination->address) : 'Levantamento no armazém' }}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Custo do serviço</dt>
                        <dd class="font-semibold text-status-returned">Incluído</dd>
                    </div>
                </dl>

                <div class="mt-4 border-t border-stone-200 pt-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Equipamentos neste aluguer</p>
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
