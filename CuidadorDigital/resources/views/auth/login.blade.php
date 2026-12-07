<x-layouts.guest title="Iniciar sessão" :back-href="route('landing')" :split="true">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Iniciar sessão</h1>
            <p class="mt-1 text-sm text-ink-muted">Bem-vindo de volta</p>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4" novalidate>
            @csrf

            <div>
                <label for="login-email" class="form-label">Email</label>
                <input
                    id="login-email"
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

            <div>
                <label for="login-password" class="form-label">Palavra-passe</label>
                <div class="relative">
                    <input
                        id="login-password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="A sua palavra-passe"
                        class="input pr-20 {{ $errors->has('email') || $errors->has('password') ? 'input-error' : '' }}"
                    >
                    <button
                        type="button"
                        data-toggle-password="login-password"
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

            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex items-center gap-2 text-ink-muted">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        @checked(old('remember'))
                        class="h-4 w-4 rounded border-border text-brand focus:ring-brand"
                    >
                    <span>Manter sessão</span>
                </label>

                <a href="{{ route('password.request') }}" class="font-medium text-brand underline hover:text-brand-hover">
                    Esqueci-me da palavra-passe
                </a>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-full">
                Entrar
            </button>
        </form>

        <p class="text-center text-sm text-ink-muted">
            Ainda não tem conta?
            <a href="{{ route('register') }}" class="font-semibold text-brand hover:underline">Criar conta</a>
        </p>
    </div>
</x-layouts.guest>
