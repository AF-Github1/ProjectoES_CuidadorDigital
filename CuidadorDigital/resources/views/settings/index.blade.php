<x-layouts.app title="Definições">
    <div class="space-y-4">
        <h1 class="text-2xl font-bold tracking-tight text-ink">Definições</h1>
        <div class="card divide-y divide-border-subtle">
            <a href="{{ route('settings.profile.edit') }}" class="flex items-center justify-between p-4 text-sm font-medium text-ink hover:bg-canvas">
                <span>Perfil e palavra-passe</span>
                <span class="text-ink-muted">&rarr;</span>
            </a>
            <form method="POST" action="{{ route('logout') }}" data-logout-form class="p-4">
                @csrf
                <button type="submit" class="btn btn-outline w-full sm:w-auto">Terminar sessão</button>
            </form>
        </div>
    </div>
</x-layouts.app>
