<x-layouts.guest title="Bem-vindo" :show-header-logo="false">
    <div class="flex flex-col items-center py-8 text-center">
        <div class="flex h-24 w-24 items-center justify-center rounded-3xl bg-brand-soft">
            <x-logo class="h-16 w-16" />
        </div>

        <h1 class="mt-6 text-3xl font-bold tracking-tight text-ink">Cuidador Digital</h1>
        <p class="mt-2 text-base text-ink-muted">A sua medicação sempre em dia</p>

        <div class="mt-10 flex w-full flex-col gap-3">
            <a href="{{ route('register') }}" class="btn btn-primary btn-lg w-full">
                Criar conta
            </a>
            <a href="{{ route('login') }}" class="btn btn-outline btn-lg w-full">
                Já tenho conta
            </a>
        </div>

        <div class="mt-10 flex flex-wrap items-center justify-center gap-4 text-xs text-ink-muted">
            <a href="{{ route('legal.about') }}" class="hover:text-brand hover:underline">Sobre a aplicação</a>
            <span aria-hidden="true">·</span>
            <a href="{{ route('legal.terms') }}" class="hover:text-brand hover:underline">Termos de Utilização</a>
            <span aria-hidden="true">·</span>
            <a href="{{ route('legal.privacy') }}" class="hover:text-brand hover:underline">Política de Privacidade</a>
        </div>
    </div>
</x-layouts.guest>
