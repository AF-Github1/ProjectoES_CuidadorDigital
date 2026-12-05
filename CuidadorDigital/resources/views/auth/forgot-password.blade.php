<x-layouts.guest title="Recuperar palavra-passe" :back-href="route('login')">
    <div class="card p-6 sm:p-7">
        <div class="mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Recuperar palavra-passe</h1>
            <p class="mt-1 text-sm text-ink-muted">
                Indique o seu email para receber um link de redefinição de palavra-passe.
            </p>
        </div>

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4" novalidate>
            @csrf

            <div>
                <label for="forgot-email" class="form-label">Email</label>
                <input
                    id="forgot-email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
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

            <button type="submit" class="btn btn-primary btn-lg w-full">
                Enviar link de recuperação
            </button>
        </form>
    </div>
</x-layouts.guest>
