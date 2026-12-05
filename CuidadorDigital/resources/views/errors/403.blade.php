<x-layouts.guest title="403 — Acesso negado">
    <div class="card p-6 text-center">
        <p class="text-xs font-bold uppercase tracking-widest text-danger">Erro 403</p>
        <h1 class="mt-2 text-2xl font-bold text-ink">Acesso negado</h1>
        <p class="mt-2 text-sm text-ink-muted">
            {{ $exception->getMessage() ?: 'Não tem permissão para aceder a esta página.' }}
        </p>
        <div class="mt-6">
            <a href="{{ auth()->check() ? route('home') : route('landing') }}" class="btn btn-primary w-full">
                Voltar à página inicial
            </a>
        </div>
    </div>
</x-layouts.guest>
