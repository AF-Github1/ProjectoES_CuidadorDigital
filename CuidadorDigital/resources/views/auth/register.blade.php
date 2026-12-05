@extends('layouts.app')

@section('title', 'Criar conta — ' . config('app.name'))

@section('content')
    <div class="mx-auto max-w-4xl border border-stone-200 bg-surface shadow-sm md:grid md:grid-cols-12">
        {{-- Brand Side Panel (desktop) --}}
        <div class="hidden flex-col justify-between border-r-4 border-brand-500 bg-secondary p-8 text-white md:col-span-5 md:flex">
            <div>
                <div class="flex h-12 w-12 items-center justify-center border border-stone-700 bg-secondary-soft" aria-hidden="true">
                    <span class="h-4 w-4 bg-brand-500"></span>
                </div>
                <p class="mt-6 font-display text-2xl font-bold leading-tight text-white">
                    Comece a alugar em minutos.
                </p>
                <ul class="mt-5 space-y-3 text-sm text-stone-300">
                    <li class="flex items-start gap-2">
                        <span class="font-bold text-brand-400">■</span>
                        <span>Orçamento dinâmico com entrega em obra.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="font-bold text-brand-400">■</span>
                        <span>Histórico completo e estatísticas de utilização.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="font-bold text-brand-400">■</span>
                        <span>Suporte técnico em obra incluído no contrato.</span>
                    </li>
                </ul>
            </div>

            <div class="border-t border-secondary-soft pt-5 text-xs text-stone-400">
                Alugueres Construção Civil Lda. · Açores
            </div>
        </div>

        {{-- Register Form --}}
        <div class="p-6 sm:p-8 md:col-span-7">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Registo de cliente</p>
            <h1 class="mt-1 font-display text-2xl font-bold text-ink">Criar conta de cliente</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Preencha os seus dados para reservar equipamento.
            </p>

            <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="name" class="form-label">Nome completo ou empresa <span class="text-status-overdue" aria-hidden="true">*</span></label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        autofocus
                        autocomplete="name"
                        @error('name') aria-invalid="true" aria-describedby="register-name-error" @enderror
                        class="input mt-1.5 @error('name') input-error @enderror"
                    >
                    @error('name')<p id="register-name-error" class="form-error">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="email" class="form-label">E-mail <span class="text-status-overdue" aria-hidden="true">*</span></label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autocomplete="email"
                            @error('email') aria-invalid="true" aria-describedby="register-email-error" @enderror
                            class="input mt-1.5 @error('email') input-error @enderror"
                        >
                        @error('email')<p id="register-email-error" class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="phone" class="form-label">Telefone <span class="text-status-overdue" aria-hidden="true">*</span></label>
                        <input
                            id="phone"
                            name="phone"
                            type="tel"
                            value="{{ old('phone') }}"
                            required
                            autocomplete="tel"
                            @error('phone') aria-invalid="true" aria-describedby="register-phone-error" @enderror
                            class="input mt-1.5 @error('phone') input-error @enderror"
                        >
                        @error('phone')<p id="register-phone-error" class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="address" class="form-label">Morada (opcional)</label>
                    <input
                        id="address"
                        name="address"
                        type="text"
                        value="{{ old('address') }}"
                        autocomplete="street-address"
                        @error('address') aria-invalid="true" aria-describedby="register-address-error" @enderror
                        class="input mt-1.5 @error('address') input-error @enderror"
                    >
                    @error('address')<p id="register-address-error" class="form-error">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="form-label">Palavra-passe <span class="text-status-overdue" aria-hidden="true">*</span></label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="new-password"
                            @error('password') aria-invalid="true" aria-describedby="register-password-error" @enderror
                            class="input mt-1.5 @error('password') input-error @enderror"
                        >
                        @error('password')<p id="register-password-error" class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="form-label">Confirmar palavra-passe <span class="text-status-overdue" aria-hidden="true">*</span></label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="input mt-1.5"
                        >
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg mt-2 w-full">
                    Registar conta
                </button>
            </form>

            <p class="mt-6 border-t border-stone-200 pt-5 text-center text-sm text-ink-muted">
                Já tem conta?
                <a href="{{ route('login') }}" class="font-semibold text-ink underline decoration-brand-500 decoration-2 underline-offset-4 hover:text-brand-700">
                    Iniciar sessão
                </a>
            </p>
        </div>
    </div>
@endsection
