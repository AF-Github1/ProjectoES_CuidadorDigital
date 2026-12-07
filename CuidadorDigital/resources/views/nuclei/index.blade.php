<x-layouts.app title="Os meus núcleos">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">
                    Olá, {{ \Illuminate\Support\Str::before($user->name, ' ') }}
                </h1>
                <p class="mt-0.5 text-sm text-ink-muted">
                    Selecione o núcleo que pretende acompanhar ou associe-se a um novo através de código de convite.
                </p>
            </div>

            <a href="{{ route('settings.profile.edit') }}" class="btn btn-outline btn-sm">
                Meu perfil
            </a>
        </div>

        @if ($nuclei->isNotEmpty())
            <section class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-ink-muted">
                        Núcleos associados ({{ $nuclei->count() }})
                    </h2>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($nuclei as $nucleus)
                        @php
                            $membership = $nucleus->members->first();
                            $unread = (int) ($nucleus->unread_notifications_count ?? 0);
                            $isActive = (int) $activeNucleusId === $nucleus->id;
                        @endphp
                        <article class="card flex flex-col justify-between gap-4 p-5 {{ $isActive ? 'border-brand ring-1 ring-brand/20' : '' }}">
                            <div class="space-y-2">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h3 class="truncate text-lg font-bold text-ink">{{ $nucleus->name }}</h3>
                                        @if ($nucleus->patient)
                                            <p class="mt-0.5 text-xs text-ink-muted">
                                                Utente: <span class="font-semibold text-ink">{{ $nucleus->patient->name }}</span>
                                            </p>
                                        @endif
                                    </div>

                                    @if ($unread > 0)
                                        <span class="shrink-0 rounded-full bg-danger px-2.5 py-0.5 text-xs font-bold text-white tabular-nums">
                                            {{ $unread }} {{ $unread === 1 ? 'alerta' : 'alertas' }}
                                        </span>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    @if ($membership)
                                        <span class="rounded-full bg-brand-soft px-2.5 py-0.5 font-semibold text-brand">
                                            {{ $membership->permissionLabel() }}
                                        </span>
                                    @endif
                                    @if ($isActive)
                                        <span class="rounded-full bg-canvas px-2.5 py-0.5 font-semibold text-ink-muted">
                                            Núcleo selecionado
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <form method="POST" action="{{ route('nucleus.switch') }}">
                                @csrf
                                <input type="hidden" name="nucleus_id" value="{{ $nucleus->id }}">
                                <button type="submit" class="btn btn-primary w-full">
                                    Entrar no núcleo &rarr;
                                </button>
                            </form>
                        </article>
                    @endforeach
                </div>
            </section>
        @else
            <x-empty-state
                title="Ainda não está associado(a) a nenhum núcleo"
                description="Peça ao utente ou ao administrador do núcleo um código de convite (CD-XXXX-XXXX) ou link para começar o acompanhamento."
            />
        @endif

        <!-- Join another nucleus with invite code -->
        <section class="card space-y-4 p-6">
            <div>
                <h2 class="text-base font-bold text-ink">Entrar num núcleo com código de convite</h2>
                <p class="mt-1 text-sm text-ink-muted">
                    Introduza o código recebido (ex: <span class="font-mono font-semibold text-ink">CD-XXXX-XXXX</span>) para se associar a um utente.
                </p>
            </div>

            <form method="POST" action="{{ route('invites.accept-code') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="flex-1">
                    <label for="hub-invite-code" class="form-label">Código de convite</label>
                    <input
                        id="hub-invite-code"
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
    </div>
</x-layouts.app>
