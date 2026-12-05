<x-layouts.guest title="404 — Página não encontrada">
    <div class="card p-6 text-center">
        <p class="text-xs font-bold uppercase tracking-widest text-brand">Erro 404</p>
        <h1 class="mt-2 text-2xl font-bold text-ink">Página não encontrada</h1>
        <p class="mt-2 text-sm text-ink-muted">
            A página que procura não existe ou foi movida.
        </p>
        <div class="mt-6">
            <a href="{{ auth()->check() ? route('home') : route('landing') }}" class="btn btn-primary w-full">
                Voltar à página inicial
            </a>
        </div>
    </div>
</x-layouts.guest>
