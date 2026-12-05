@extends('layouts.app')

@section('title', 'Editar obra — Alugueres Construção Civil Lda.')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'As minhas obras', 'href' => route('client.worksites.index')],
        ['label' => 'Editar ' . $worksite->name],
    ]" />

    <div class="mx-auto max-w-2xl">
        <div class="mb-6 border-b border-stone-200 pb-4">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Locais de entrega</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                Editar obra
            </h1>
        </div>

        <x-card>
            <form method="POST" action="{{ route('client.worksites.update', $worksite) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="worksite-name" class="form-label">Nome da obra <span class="text-status-overdue" aria-hidden="true">*</span></label>
                    <input
                        id="worksite-name"
                        name="name"
                        type="text"
                        value="{{ old('name', $worksite->name) }}"
                        placeholder="Ex.: Obra Loteamento São Gonçalo"
                        required
                        class="input mt-1.5 @error('name') input-error @enderror"
                    >
                    @error('name')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="worksite-address" class="form-label">Morada <span class="text-status-overdue" aria-hidden="true">*</span></label>
                    <input
                        id="worksite-address"
                        name="address"
                        type="text"
                        value="{{ old('address', $worksite->address) }}"
                        placeholder="Rua, número ou zona"
                        required
                        class="input mt-1.5 @error('address') input-error @enderror"
                    >
                    @error('address')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="worksite-postal-code" class="form-label">Código postal</label>
                        <input
                            id="worksite-postal-code"
                            name="postal_code"
                            type="text"
                            value="{{ old('postal_code', $worksite->postal_code) }}"
                            placeholder="9500-000"
                            class="input mt-1.5 @error('postal_code') input-error @enderror"
                        >
                        @error('postal_code')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="worksite-municipality" class="form-label">Concelho <span class="text-status-overdue" aria-hidden="true">*</span></label>
                        <select
                            id="worksite-municipality"
                            name="municipality"
                            required
                            class="input mt-1.5 @error('municipality') input-error @enderror"
                        >
                            <option value="">— Selecione o concelho —</option>
                            @foreach ($municipalities as $municipality)
                                <option
                                    value="{{ $municipality }}"
                                    @selected(old('municipality', $selectedMunicipality) === $municipality)
                                >
                                    {{ $municipality }}
                                </option>
                            @endforeach
                        </select>
                        @error('municipality')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-stone-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <a href="{{ route('client.worksites.index') }}" class="btn btn-ghost">
                        Cancelar
                    </a>
                    <button type="submit" class="btn btn-primary">
                        Atualizar obra
                    </button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
