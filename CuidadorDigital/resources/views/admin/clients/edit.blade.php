@extends('layouts.app')

@section('title', 'Editar cliente — ' . $client->name)

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Clientes', 'href' => route('admin.clients.index')],
        ['label' => $client->name, 'href' => route('admin.clients.show', $client)],
        ['label' => 'Editar'],
    ]" />

    <div class="mx-auto max-w-2xl">
        <div class="mb-6 border-b border-stone-200 pb-4">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Edição administrativa</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                Editar cliente #{{ $client->id_user }}
            </h1>
        </div>

        <x-alert type="warning" :dismissible="false" class="mb-6">
            Alteração administrativa aos dados do cliente. Esta ação será registada no histórico de auditoria.
        </x-alert>

        <x-card>
            <form method="POST" action="{{ route('admin.clients.update', $client) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="client-name" class="form-label">Nome <span class="text-status-overdue" aria-hidden="true">*</span></label>
                    <input
                        id="client-name"
                        name="name"
                        type="text"
                        value="{{ old('name', $client->name) }}"
                        required
                        class="input mt-1.5 @error('name') input-error @enderror"
                    >
                    @error('name')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="client-email" class="form-label">E-mail <span class="text-status-overdue" aria-hidden="true">*</span></label>
                    <input
                        id="client-email"
                        name="email"
                        type="email"
                        value="{{ old('email', $client->email) }}"
                        required
                        class="input mt-1.5 @error('email') input-error @enderror"
                    >
                    @error('email')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="client-phone" class="form-label">Telefone <span class="text-status-overdue" aria-hidden="true">*</span></label>
                        <input
                            id="client-phone"
                            name="phone"
                            type="tel"
                            value="{{ old('phone', $client->phone) }}"
                            required
                            class="input mt-1.5 @error('phone') input-error @enderror"
                        >
                        @error('phone')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="client-address" class="form-label">Morada</label>
                        <input
                            id="client-address"
                            name="address"
                            type="text"
                            value="{{ old('address', $client->address) }}"
                            class="input mt-1.5 @error('address') input-error @enderror"
                        >
                        @error('address')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 border-t border-stone-200 pt-5 sm:grid-cols-2">
                    <div>
                        <label for="client-password" class="form-label">Nova palavra-passe (opcional)</label>
                        <input
                            id="client-password"
                            name="password"
                            type="password"
                            autocomplete="new-password"
                            class="input mt-1.5 @error('password') input-error @enderror"
                        >
                        @error('password')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="client-password-confirmation" class="form-label">Confirmar palavra-passe</label>
                        <input
                            id="client-password-confirmation"
                            name="password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            class="input mt-1.5"
                        >
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-stone-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <a href="{{ route('admin.clients.show', $client) }}" class="btn btn-ghost">
                        Cancelar
                    </a>

                    <button type="submit" class="btn btn-primary btn-lg">
                        Guardar alterações
                    </button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
