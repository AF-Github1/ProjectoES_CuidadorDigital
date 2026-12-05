@extends('layouts.app')

@section('title', 'O meu perfil — Alugueres Construção Civil Lda.')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Painel do cliente', 'href' => route('client.dashboard')],
        ['label' => 'Perfil'],
    ]" />

    <div class="mx-auto max-w-2xl">
        <div class="mb-6 border-b border-stone-200 pb-4">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Dados da conta</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                O meu perfil
            </h1>
        </div>

        <x-card>
            <form method="POST" action="{{ route('client.profile.update') }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    <h2 class="font-display text-base font-bold text-ink">Informação pessoal</h2>

                    <div>
                        <label for="profile-name" class="form-label">Nome completo <span class="text-status-overdue" aria-hidden="true">*</span></label>
                        <input
                            id="profile-name"
                            name="name"
                            type="text"
                            value="{{ old('name', $client->name) }}"
                            required
                            autocomplete="name"
                            @error('name') aria-invalid="true" aria-describedby="profile-name-error" @enderror
                            class="input mt-1.5 @error('name') input-error @enderror"
                        >
                        @error('name')<p id="profile-name-error" class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="profile-email" class="form-label">E-mail <span class="text-status-overdue" aria-hidden="true">*</span></label>
                        <input
                            id="profile-email"
                            name="email"
                            type="email"
                            value="{{ old('email', $client->email) }}"
                            required
                            autocomplete="email"
                            @error('email') aria-invalid="true" aria-describedby="profile-email-error" @enderror
                            class="input mt-1.5 @error('email') input-error @enderror"
                        >
                        @error('email')<p id="profile-email-error" class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="profile-phone" class="form-label">Telefone <span class="text-status-overdue" aria-hidden="true">*</span></label>
                            <input
                                id="profile-phone"
                                name="phone"
                                type="tel"
                                value="{{ old('phone', $client->phone) }}"
                                required
                                autocomplete="tel"
                                @error('phone') aria-invalid="true" aria-describedby="profile-phone-error" @enderror
                                class="input mt-1.5 @error('phone') input-error @enderror"
                            >
                            @error('phone')<p id="profile-phone-error" class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="profile-address" class="form-label">Morada</label>
                            <input
                                id="profile-address"
                                name="address"
                                type="text"
                                value="{{ old('address', $client->address) }}"
                                autocomplete="street-address"
                                @error('address') aria-invalid="true" aria-describedby="profile-address-error" @enderror
                                class="input mt-1.5 @error('address') input-error @enderror"
                            >
                            @error('address')<p id="profile-address-error" class="form-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="space-y-4 border-t border-stone-200 pt-6">
                    <div>
                        <h2 class="font-display text-base font-bold text-ink">Alterar palavra-passe (opcional)</h2>
                        <p class="text-xs text-ink-muted">
                            Deixe em branco caso não pretenda alterar a sua palavra-passe atual.
                        </p>
                    </div>

                    <div>
                        <label for="profile-current-password" class="form-label">Palavra-passe atual</label>
                        <input
                            id="profile-current-password"
                            name="current_password"
                            type="password"
                            autocomplete="current-password"
                            @error('current_password') aria-invalid="true" aria-describedby="profile-current-password-error" @enderror
                            class="input mt-1.5 @error('current_password') input-error @enderror"
                        >
                        @error('current_password')<p id="profile-current-password-error" class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="profile-password" class="form-label">Nova palavra-passe</label>
                            <input
                                id="profile-password"
                                name="password"
                                type="password"
                                autocomplete="new-password"
                                @error('password') aria-invalid="true" aria-describedby="profile-password-error" @enderror
                                class="input mt-1.5 @error('password') input-error @enderror"
                            >
                            @error('password')<p id="profile-password-error" class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="profile-password-confirmation" class="form-label">Confirmar nova palavra-passe</label>
                            <input
                                id="profile-password-confirmation"
                                name="password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                class="input mt-1.5"
                            >
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-stone-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <a href="{{ route('client.dashboard') }}" class="btn btn-ghost">
                        Voltar ao painel
                    </a>

                    <button type="submit" class="btn btn-primary btn-lg">
                        Guardar alterações
                    </button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
