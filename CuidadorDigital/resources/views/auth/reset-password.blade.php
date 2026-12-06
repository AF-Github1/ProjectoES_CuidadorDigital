<x-layouts.guest title="Redefinir palavra-passe" :back-href="route('login')">
    <div class="card p-6 sm:p-7">
        <div class="mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Redefinir palavra-passe</h1>
            <p class="mt-1 text-sm text-ink-muted">Escolha uma nova palavra-passe para a sua conta.</p>
        </div>

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            @error('token')
                <p class="form-error" role="alert">
                    <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-danger text-[10px] font-bold text-white" aria-hidden="true">!</span>
                    <span>{{ $message }}</span>
                </p>
            @enderror

            <div>
                <label for="reset-email" class="form-label">Email</label>
                <input
                    id="reset-email"
                    type="email"
                    name="email"
                    value="{{ old('email', $email) }}"
                    required
                    autocomplete="email"
                    class="input {{ $errors->has('email') ? 'input-error' : '' }}"
                >
                @error('email')
                    <p class="form-error" role="alert">
                        <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-danger text-[10px] font-bold text-white" aria-hidden="true">!</span>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div>
                <label for="reset-password" class="form-label">Nova palavra-passe</label>
                <div class="relative">
                    <input
                        id="reset-password"
                        type="password"
                        name="password"
                        required
                        autocomplete="new-password"
                        class="input pr-20 {{ $errors->has('password') ? 'input-error' : '' }}"
                    >
                    <button
                        type="button"
                        data-toggle-password="reset-password"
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

            <div>
                <label for="reset-password-confirmation" class="form-label">Confirmar palavra-passe</label>
                <div class="relative">
                    <input
                        id="reset-password-confirmation"
                        type="password"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        class="input pr-20"
                    >
                    <button
                        type="button"
                        data-toggle-password="reset-password-confirmation"
                        aria-pressed="false"
                        class="absolute inset-y-0 right-3 flex items-center text-xs font-semibold text-brand hover:text-brand-hover"
                    >
                        Mostrar
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-full">
                Guardar nova palavra-passe
            </button>
        </form>
    </div>
</x-layouts.guest>
