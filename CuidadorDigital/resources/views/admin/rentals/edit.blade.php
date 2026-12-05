@extends('layouts.app')

@section('title', 'Forçar alteração — Aluguer #' . $rental->id_record)

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Alugueres', 'href' => route('admin.rentals.index')],
        ['label' => 'Aluguer #' . $rental->id_record, 'href' => route('admin.rentals.show', $rental)],
        ['label' => 'Forçar alteração'],
    ]" />

    <div class="mx-auto max-w-2xl">
        <div class="mb-6 border-b border-stone-200 pb-4">
            <p class="text-xs font-bold uppercase tracking-widest text-status-overdue">Ação privilegiada</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                Forçar alteração — Aluguer #{{ $rental->id_record }}
            </h1>
            <p class="mt-1 text-sm text-ink-muted">
                @if ($rental->client)
                    Cliente: <strong class="text-ink">{{ $rental->client->name }}</strong>
                @endif
                @if ($rental->equipment->isNotEmpty())
                    · Equipamentos:
                    <span class="text-ink">
                        {{ $rental->equipment->map(fn ($u) => $u->name . ' (#' . $u->pin . ')')->implode(', ') }}
                    </span>
                @endif
            </p>
        </div>

        <x-alert type="warning" :dismissible="false" class="mb-6">
            Alteração forçada: ignora as regras de estado e fica registada.
        </x-alert>

        <x-card>
            <form method="POST" action="{{ route('admin.rentals.update', $rental) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="force-rental-date" class="form-label">Data de início <span class="text-status-overdue" aria-hidden="true">*</span></label>
                        <input
                            id="force-rental-date"
                            name="rental_date"
                            type="date"
                            value="{{ old('rental_date', $rental->rental_date?->toDateString()) }}"
                            required
                            class="input mt-1.5 @error('rental_date') input-error @enderror"
                        >
                        @error('rental_date')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="force-max-return-date" class="form-label">Data prevista de devolução <span class="text-status-overdue" aria-hidden="true">*</span></label>
                        <input
                            id="force-max-return-date"
                            name="max_return_date"
                            type="date"
                            value="{{ old('max_return_date', $rental->max_return_date?->toDateString()) }}"
                            required
                            class="input mt-1.5 @error('max_return_date') input-error @enderror"
                        >
                        @error('max_return_date')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="force-return-date" class="form-label">Data efetiva de devolução</label>
                        <input
                            id="force-return-date"
                            name="return_date"
                            type="date"
                            value="{{ old('return_date', $rental->return_date?->toDateString()) }}"
                            class="input mt-1.5 @error('return_date') input-error @enderror"
                        >
                        @error('return_date')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="force-price" class="form-label">Preço (€) <span class="text-status-overdue" aria-hidden="true">*</span></label>
                        <input
                            id="force-price"
                            name="price"
                            type="number"
                            step="0.01"
                            min="0"
                            value="{{ old('price', $rental->price) }}"
                            required
                            class="input mt-1.5 @error('price') input-error @enderror"
                        >
                        @error('price')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="force-status" class="form-label">Estado <span class="text-status-overdue" aria-hidden="true">*</span></label>
                        <select
                            id="force-status"
                            name="order_status"
                            required
                            class="input mt-1.5 @error('order_status') input-error @enderror"
                        >
                            @foreach ($statuses as $st)
                                <option value="{{ $st->value }}" @selected(old('order_status', $rental->order_status->value) === $st->value)>
                                    {{ $st->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('order_status')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="force-description" class="form-label">Descrição / notas do contrato</label>
                    <textarea
                        id="force-description"
                        name="description"
                        rows="3"
                        class="input mt-1.5 @error('description') input-error @enderror"
                    >{{ old('description', $rental->description) }}</textarea>
                    @error('description')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                <div class="border-t border-stone-200 pt-5">
                    <label for="force-reason" class="form-label">Motivo da alteração forçada <span class="text-status-overdue" aria-hidden="true">*</span></label>
                    <textarea
                        id="force-reason"
                        name="reason"
                        rows="3"
                        placeholder="Indique o motivo obrigatório para o registo de auditoria..."
                        required
                        class="input mt-1.5 @error('reason') input-error @enderror"
                    >{{ old('reason') }}</textarea>
                    @error('reason')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-stone-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <a href="{{ route('admin.rentals.show', $rental) }}" class="btn btn-ghost">
                        Cancelar
                    </a>

                    <button type="submit" class="btn btn-danger btn-lg">
                        Aplicar alteração forçada
                    </button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
