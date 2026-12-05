<x-layouts.app title="Definições">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink">Definições</h1>
            <p class="mt-0.5 text-sm text-ink-muted">Gerir a sua conta, o núcleo ativo e as preferências da aplicação.</p>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <!-- Section: Conta -->
            <section class="card overflow-hidden">
                <div class="border-b border-border-subtle bg-canvas px-5 py-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-ink-muted">Conta</h2>
                </div>
                <div class="divide-y divide-border-subtle">
                    <a href="{{ route('settings.profile.edit') }}" class="flex items-center justify-between px-5 py-4 text-sm font-semibold text-ink hover:bg-canvas">
                        <span>Perfil e credenciais</span>
                        <span class="text-ink-muted">&rarr;</span>
                    </a>
                    @if ($nucleus)
                        <a href="{{ route('settings.notifications.edit') }}" class="flex items-center justify-between px-5 py-4 text-sm font-semibold text-ink hover:bg-canvas">
                            <span>Notificações</span>
                            <span class="text-ink-muted">&rarr;</span>
                        </a>
                    @endif
                </div>
            </section>

            <!-- Section: Nucleus -->
            @if ($nucleus)
                <section class="card overflow-hidden">
                    <div class="border-b border-border-subtle bg-canvas px-5 py-3">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-ink-muted">{{ $nucleus->name }}</h2>
                    </div>
                    <div class="divide-y divide-border-subtle">
                        <a href="{{ route('settings.members.index') }}" class="flex items-center justify-between px-5 py-4 text-sm font-semibold text-ink hover:bg-canvas">
                            <span>Membros e permissões</span>
                            <span class="text-ink-muted">&rarr;</span>
                        </a>
                        @can('createInvite', $nucleus)
                            <a href="{{ route('settings.invites.index') }}" class="flex items-center justify-between px-5 py-4 text-sm font-semibold text-ink hover:bg-canvas">
                                <span>Convidar pessoa</span>
                                <span class="text-ink-muted">&rarr;</span>
                            </a>
                        @endcan
                        @can('manageChannels', $nucleus)
                            <a href="{{ route('settings.channels.index') }}" class="flex items-center justify-between px-5 py-4 text-sm font-semibold text-ink hover:bg-canvas">
                                <span>Canais externos</span>
                                <span class="text-ink-muted">&rarr;</span>
                            </a>
                        @endcan
                    </div>
                </section>
            @endif

            <!-- Section: Aplicação -->
            <section class="card overflow-hidden md:col-span-2">
                <div class="border-b border-border-subtle bg-canvas px-5 py-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-ink-muted">Aplicação</h2>
                </div>
                <div class="divide-y divide-border-subtle">
                    <a href="{{ route('legal.terms') }}" class="flex items-center justify-between px-5 py-4 text-sm font-semibold text-ink hover:bg-canvas">
                        <span>Termos e políticas</span>
                        <span class="text-ink-muted">&rarr;</span>
                    </a>
                    <a href="{{ route('legal.about') }}" class="flex items-center justify-between px-5 py-4 text-sm font-semibold text-ink hover:bg-canvas">
                        <span>Sobre a aplicação</span>
                        <span class="text-ink-muted">&rarr;</span>
                    </a>
                    @if ($nucleus)
                        <a href="{{ route('settings.export') }}" class="flex items-center justify-between px-5 py-4 text-sm font-semibold text-ink hover:bg-canvas">
                            <span>Exportar definições (JSON)</span>
                            <span class="text-brand">&darr;</span>
                        </a>
                    @endif
                </div>
            </section>
        </div>

        <form method="POST" action="{{ route('logout') }}" data-logout-form class="pt-2">
            @csrf
            <button type="submit" class="btn btn-outline w-full sm:w-auto">
                Terminar Sessão
            </button>
        </form>
    </div>
</x-layouts.app>
