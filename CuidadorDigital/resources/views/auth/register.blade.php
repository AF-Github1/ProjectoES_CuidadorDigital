@php
    $selectedRole = old('role', $inviteToken ? 'caregiver' : 'patient');
@endphp

<x-layouts.guest title="Criar conta" :back-href="route('landing')">
    <div class="card p-6 sm:p-7">
        <div class="mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Criar conta</h1>
            <p class="mt-1 text-sm text-ink-muted">Quem vai usar a app?</p>
        </div>

        <form method="POST" action="{{ route('register.store') }}" class="space-y-4" novalidate>
            @csrf
            @if ($inviteToken)
                <input type="hidden" name="invite_token" value="{{ old('invite_token', $inviteToken) }}">
                <div class="flex items-center justify-between gap-2 rounded-xl border border-brand/30 bg-brand-soft px-3.5 py-2.5 text-xs text-brand">
                    <span class="font-semibold">Registo associado a um convite de núcleo.</span>
                    <a href="{{ route('register', ['cancel_invite' => 1]) }}" class="shrink-0 font-semibold underline hover:text-brand-hover">
                        Cancelar convite
                    </a>
                </div>
            @endif
            @error('invite_token')
                <p class="form-error" role="alert">
                    <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-danger text-[10px] font-bold text-white" aria-hidden="true">!</span>
                    <span>{{ $message }}</span>
                </p>
            @enderror

            <!-- Role Selector Cards -->
            <div>
                <div class="grid grid-cols-2 gap-3">
                    <label
                        data-role-card
                        class="relative flex cursor-pointer flex-col rounded-2xl border p-4 transition-all {{ $selectedRole === 'patient' ? 'border-brand bg-brand-soft ring-2 ring-brand/20' : 'border-border bg-surface hover:border-brand/50' }}"
                    >
                        <input
                            type="radio"
                            name="role"
                            value="patient"
                            class="sr-only"
                            @checked($selectedRole === 'patient')
                        >
                        <span
                            data-role-check
                            class="{{ $selectedRole === 'patient' ? '' : 'hidden' }} absolute top-3 right-3 flex h-5 w-5 items-center justify-center rounded-full bg-brand text-white"
                            aria-hidden="true"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                        <span class="text-sm font-bold text-ink">Utente</span>
                        <span class="mt-1 text-xs text-ink-muted">Tomo medicação</span>
                    </label>

                    <label
                        data-role-card
                        class="relative flex cursor-pointer flex-col rounded-2xl border p-4 transition-all {{ $selectedRole === 'caregiver' ? 'border-brand bg-brand-soft ring-2 ring-brand/20' : 'border-border bg-surface hover:border-brand/50' }}"
                    >
                        <input
                            type="radio"
                            name="role"
                            value="caregiver"
                            class="sr-only"
                            @checked($selectedRole === 'caregiver')
                        >
                        <span
                            data-role-check
                            class="{{ $selectedRole === 'caregiver' ? '' : 'hidden' }} absolute top-3 right-3 flex h-5 w-5 items-center justify-center rounded-full bg-brand text-white"
                            aria-hidden="true"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                        <span class="text-sm font-bold text-ink">Cuidador</span>
                        <span class="mt-1 text-xs text-ink-muted">Acompanho alguém</span>
                    </label>
                </div>
                @error('role')
                    <p class="form-error" role="alert">
                        <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-danger text-[10px] font-bold text-white" aria-hidden="true">!</span>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <!-- Nome completo -->
            <div>
                <label for="register-name" class="form-label">Nome completo</label>
                <input
                    id="register-name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    autocomplete="name"
                    placeholder="Ex: Teresa Vieira"
                    class="input {{ $errors->has('name') ? 'input-error' : '' }}"
                >
                @error('name')
                    <p class="form-error" role="alert">
                        <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-danger text-[10px] font-bold text-white" aria-hidden="true">!</span>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <!-- Email -->
            <div>
                <label for="register-email" class="form-label">Email</label>
                <input
                    id="register-email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autocomplete="email"
                    placeholder="nome@exemplo.pt"
                    class="input {{ $errors->has('email') ? 'input-error' : '' }}"
                >
                @error('email')
                    <p class="form-error" role="alert">
                        <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-danger text-[10px] font-bold text-white" aria-hidden="true">!</span>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <!-- Telefone -->
            <div>
                <label for="register-phone" class="form-label">Telefone</label>
                <input
                    id="register-phone"
                    type="tel"
                    name="phone"
                    value="{{ old('phone') }}"
                    required
                    autocomplete="tel"
                    placeholder="+351 960 000 000"
                    class="input {{ $errors->has('phone') ? 'input-error' : '' }}"
                >
                @error('phone')
                    <p class="form-error" role="alert">
                        <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-danger text-[10px] font-bold text-white" aria-hidden="true">!</span>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <!-- Palavra-passe -->
            <div>
                <label for="register-password" class="form-label">Palavra-passe</label>
                <div class="relative">
                    <input
                        id="register-password"
                        type="password"
                        name="password"
                        required
                        autocomplete="new-password"
                        placeholder="Mínimo 8 caracteres"
                        class="input pr-20 {{ $errors->has('password') ? 'input-error' : '' }}"
                    >
                    <button
                        type="button"
                        data-toggle-password="register-password"
                        aria-pressed="false"
                        class="absolute inset-y-0 right-3 flex items-center text-xs font-semibold text-brand hover:text-brand-hover"
                    >
                        Mostrar
                    </button>
                </div>
                @error('password')
                    <p class="form-error" role="alert">
                        <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-danger text-[10px] font-bold text-white" aria-hidden="true">!</span>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <!-- Confirmar palavra-passe -->
            <div>
                <label for="register-password-confirmation" class="form-label">Confirmar palavra-passe</label>
                <div class="relative">
                    <input
                        id="register-password-confirmation"
                        type="password"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="Repita a palavra-passe"
                        class="input pr-20 {{ $errors->has('password') ? 'input-error' : '' }}"
                    >
                    <button
                        type="button"
                        data-toggle-password="register-password-confirmation"
                        aria-pressed="false"
                        class="absolute inset-y-0 right-3 flex items-center text-xs font-semibold text-brand hover:text-brand-hover"
                    >
                        Mostrar
                    </button>
                </div>
            </div>

            <p class="pt-1 text-center text-xs leading-relaxed text-ink-muted">
                Ao registar-se, aceita os
                <a href="{{ route('legal.terms') }}" class="font-medium text-brand underline hover:text-brand-hover">Termos de Utilização</a>
                e a
                <a href="{{ route('legal.privacy') }}" class="font-medium text-brand underline hover:text-brand-hover">Política de Privacidade</a>.
            </p>

            <button type="submit" class="btn btn-primary btn-lg w-full">
                Registar
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-ink-muted">
            Já tem conta?
            <a href="{{ route('login') }}" class="font-semibold text-brand hover:underline">Iniciar sessão</a>
        </p>
    </div>
</x-layouts.guest>
