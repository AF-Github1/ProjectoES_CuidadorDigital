@extends('layouts.app')

@section('title', 'Iniciar sessão — ' . config('app.name'))

@section('content')
    <div class="mx-auto max-w-4xl border border-stone-200 bg-surface shadow-sm md:grid md:grid-cols-12">
        {{-- Brand Side Panel (desktop) --}}
        <div class="hidden flex-col justify-between border-r-4 border-brand-500 bg-secondary p-8 text-white md:col-span-5 md:flex">
            <div>
                <div class="flex h-12 w-12 items-center justify-center border border-stone-700 bg-secondary-soft" aria-hidden="true">
                    <span class="h-4 w-4 bg-brand-500"></span>
                </div>
                <p class="mt-6 font-display text-2xl font-bold leading-tight text-white">
                    Alugueres Construção Civil Lda.
                </p>
                <p class="mt-3 text-sm text-stone-300">
                    Gerencie reservas, prolongamentos, faturas e pedidos de assistência técnica num só lugar.
                </p>
            </div>

            <div class="border-t border-secondary-soft pt-5 text-xs text-stone-400">
                <p class="font-semibold uppercase tracking-wider text-brand-400">Acesso unificado</p>
                <p class="mt-1">Clientes e administradores entram através do mesmo formulário.</p>
            </div>
        </div>

        {{-- Login Form --}}
        <div class="p-6 sm:p-8 md:col-span-7">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Área reservada</p>
            <h1 class="mt-1 font-display text-2xl font-bold text-ink">Iniciar sessão</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Aceda com a sua conta de cliente ou administrador.
            </p>

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5">
                @csrf

                <div>
                    <label for="email" class="form-label">E-mail <span class="text-status-overdue" aria-hidden="true">*</span></label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        @error('email') aria-invalid="true" aria-describedby="login-email-error" @enderror
                        class="input mt-1.5 @error('email') input-error @enderror"
                    >
                    @error('email')<p id="login-email-error" class="form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="form-label">Palavra-passe <span class="text-status-overdue" aria-hidden="true">*</span></label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        @error('password') aria-invalid="true" aria-describedby="login-password-error" @enderror
                        class="input mt-1.5 @error('password') input-error @enderror"
                    >
                    @error('password')<p id="login-password-error" class="form-error">{{ $message }}</p>@enderror
                </div>

                <div class="flex items-center gap-2">
                    <input
                        id="remember"
                        name="remember"
                        type="checkbox"
                        value="1"
                        @checked(old('remember'))
                        class="h-4 w-4 border-stone-300 text-brand-500 focus:ring-brand-500"
                    >
                    <label for="remember" class="text-sm text-ink-muted">Manter sessão iniciada</label>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-full">
                    Entrar
                </button>
            </form>

            <p class="mt-6 border-t border-stone-200 pt-5 text-center text-sm text-ink-muted">
                Ainda não tem conta?
                <a href="{{ route('register') }}" class="font-semibold text-ink underline decoration-brand-500 decoration-2 underline-offset-4 hover:text-brand-700">
                    Criar conta de cliente
                </a>
            </p>
        </div>
    </div>
@endsection
