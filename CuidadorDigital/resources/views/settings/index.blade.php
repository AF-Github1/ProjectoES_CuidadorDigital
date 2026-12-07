@php
    use App\Enums\NucleusPermission;

    $membership = ($user && $nucleus) ? $user->membershipFor($nucleus) : null;
    $isBasicPatient = $user && $user->isPatient() && $membership?->permission === NucleusPermission::Basic;
    $isSuperAdmin = $user && $nucleus && $user->isSuperAdminOf($nucleus);
@endphp

<x-layouts.app title="Definições">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink">Definições</h1>
            <p class="mt-0.5 text-sm text-ink-muted">
                @if ($isBasicPatient)
                    A sua conta está em modo simplificado de acesso básico.
                @else
                    Gerir a sua conta, o núcleo ativo e as preferências da aplicação.
                @endif
            </p>
        </div>

        @if ($isBasicPatient)
            <div class="card space-y-3 p-6">
                <h2 class="text-base font-bold text-ink">Definições geridas pelo Super Administrador</h2>
                <p class="text-sm text-ink-muted">
                    Enquanto utente com acesso básico, as configurações de conta, medicação e notificações são geridas pelo Super Administrador do seu núcleo.
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-2 text-xs font-semibold text-brand">
                    <a href="{{ route('legal.privacy') }}" class="hover:underline">Política de Privacidade</a>
                    <span class="text-ink-muted">·</span>
                    <a href="{{ route('legal.terms') }}" class="hover:underline">Termos de Utilização</a>
                    <span class="text-ink-muted">·</span>
                    <a href="{{ route('legal.about') }}" class="hover:underline">Sobre a aplicação</a>
                </div>
            </div>
        @else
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
                            @if ($isSuperAdmin)
                                <a href="{{ route('settings.patient-account.edit') }}" class="flex items-center justify-between bg-brand-soft/40 px-5 py-4 text-sm font-semibold text-brand hover:bg-brand-soft">
                                    <span>Gerir conta do utente (Super Admin)</span>
                                    <span>&rarr;</span>
                                </a>
                            @endif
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
                        <a href="{{ route('legal.privacy') }}" class="flex items-center justify-between px-5 py-4 text-sm font-semibold text-ink hover:bg-canvas">
                            <span>Política de Privacidade (RGPD)</span>
                            <span class="text-ink-muted">&rarr;</span>
                        </a>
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

                <!-- Section: Entrar num núcleo com código (only for Caregivers — patients belong to 1 nucleus) -->
                @if ($user->isCaregiver())
                    <section class="card overflow-hidden md:col-span-2">
                        <div class="border-b border-border-subtle bg-canvas px-5 py-3">
                            <h2 class="text-xs font-bold uppercase tracking-wider text-ink-muted">Entrar noutro núcleo</h2>
                        </div>
                        <form method="POST" action="{{ route('invites.accept-code') }}" class="flex flex-col gap-3 p-5 sm:flex-row sm:items-end">
                            @csrf
                            <div class="flex-1">
                                <label for="settings-invite-code" class="form-label">Código de convite</label>
                                <input
                                    id="settings-invite-code"
                                    type="text"
                                    name="code"
                                    value="{{ old('code') }}"
                                    required
                                    placeholder="CD-XXXX-XXXX"
                                    class="input font-mono uppercase {{ $errors->has('code') ? 'input-error' : '' }}"
                                >
                                @error('code') <p class="form-error">{{ $message }}</p> @enderror
                            </div>
                            <button type="submit" class="btn btn-primary sm:shrink-0">Entrar no núcleo</button>
                        </form>
                    </section>
                @endif
            </div>
        @endif

        <form method="POST" action="{{ route('logout') }}" data-logout-form class="pt-2">
            @csrf
            <button type="submit" class="btn btn-outline w-full sm:w-auto">
                Terminar Sessão
            </button>
        </form>
    </div>
</x-layouts.app>
