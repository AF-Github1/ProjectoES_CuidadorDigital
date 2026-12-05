<x-layouts.guest title="Convite de núcleo" :back-href="route('landing')">
    <div class="card p-6 sm:p-7">
        @if ($invite)
            <div class="text-center">
                <span class="inline-flex rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand">
                    Convite de acompanhamento
                </span>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-ink">
                    {{ $invite->nucleus->name }}
                </h1>
                <p class="mt-2 text-sm text-ink-muted">
                    Foi convidado(a) para integrar este núcleo com nível de permissão
                    <strong class="font-semibold text-ink">{{ $invite->permission->label() }}</strong>.
                </p>
            </div>

            <div class="mt-6 flex flex-col gap-3">
                @auth
                    <form method="POST" action="{{ route('invites.accept', ['token' => $invite->token]) }}" data-submit-once>
                        @csrf
                        <button type="submit" class="btn btn-primary btn-lg w-full">
                            Aceitar convite
                        </button>
                    </form>
                    <a href="{{ route('home') }}" class="btn btn-ghost w-full">Cancelar</a>
                @else
                    <a href="{{ route('register', ['invite' => $invite->token]) }}" class="btn btn-primary btn-lg w-full">
                        Criar conta e aceitar
                    </a>
                    <a href="{{ route('login', ['invite' => $invite->token]) }}" class="btn btn-outline btn-lg w-full">
                        Já tenho conta — Entrar
                    </a>
                @endauth
            </div>
        @else
            <div class="text-center">
                <span class="inline-flex rounded-full bg-danger-bg px-3 py-1 text-xs font-semibold text-danger">
                    Convite indisponível
                </span>
                <h1 class="mt-3 text-xl font-bold text-ink">Convite inválido ou expirado</h1>
                <p class="mt-2 text-sm text-ink-muted">{{ $errorMessage }}</p>
                <div class="mt-6">
                    <a href="{{ auth()->check() ? route('home') : route('landing') }}" class="btn btn-primary w-full">
                        Voltar ao início
                    </a>
                </div>
            </div>
        @endif
    </div>
</x-layouts.guest>
