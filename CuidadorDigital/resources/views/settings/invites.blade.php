<x-layouts.app title="Convidar pessoa">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">Convidar pessoa</h1>
                <p class="mt-0.5 text-sm text-ink-muted">{{ $nucleus->name }}</p>
            </div>
            <a href="{{ route('settings.index') }}" class="btn btn-outline btn-sm">&larr; Voltar</a>
        </div>

        @if (session('created_invite_url'))
            <div class="rounded-2xl border border-brand/40 bg-brand-soft p-5 space-y-3">
                <p class="text-sm font-bold text-brand">Convite pronto a partilhar</p>
                <div class="flex flex-wrap items-center gap-2">
                    <code class="rounded-xl bg-surface px-3 py-2 font-mono text-sm font-bold text-ink">{{ session('created_invite_code') }}</code>
                    <button type="button" data-copy-text="{{ session('created_invite_code') }}" class="btn btn-outline btn-sm">
                        Copiar código
                    </button>
                    <button type="button" data-copy-text="{{ session('created_invite_url') }}" class="btn btn-primary btn-sm">
                        Copiar link
                    </button>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('nuclei.invites.store', $nucleus) }}" class="card grid gap-4 p-6 sm:grid-cols-3 sm:items-end">
            @csrf

            <div>
                <label for="invite-permission" class="form-label">Permissão atribuída</label>
                <select id="invite-permission" name="permission" class="input {{ $errors->has('permission') ? 'input-error' : '' }}">
                    <option value="basic" @selected(old('permission', 'basic') === 'basic')>Acesso básico</option>
                    <option value="edit" @selected(old('permission') === 'edit')>Edição</option>
                    @if (auth()->user()->isSuperAdminOf($nucleus))
                        <option value="full" @selected(old('permission') === 'full')>Administração completa</option>
                    @endif
                </select>
                @error('permission') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="invite-hours" class="form-label">Validade (horas)</label>
                <input id="invite-hours" type="number" name="expires_in_hours" min="1" max="168" value="{{ old('expires_in_hours', 48) }}" class="input tabular-nums {{ $errors->has('expires_in_hours') ? 'input-error' : '' }}">
                @error('expires_in_hours') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="btn btn-primary">Gerar convite</button>
        </form>

        <section class="card p-6">
            <h2 class="text-base font-bold text-ink">Convites recentes</h2>

            @if ($invites->isEmpty())
                <p class="mt-3 text-sm text-ink-muted">Nenhum convite gerado recentemente.</p>
            @else
                <div class="mt-4 divide-y divide-border-subtle">
                    @foreach ($invites as $invite)
                        <div class="flex flex-col gap-3 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="font-mono text-sm font-bold text-ink">{{ $invite->code }}</p>
                                <p class="text-xs text-ink-muted">
                                    {{ $invite->permission->label() }} · Expira em {{ $invite->expires_at->format('d/m/Y H:i') }}
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($invite->isUsed())
                                    <span class="rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand">Utilizado</span>
                                @elseif ($invite->isExpired())
                                    <span class="rounded-full bg-canvas px-3 py-1 text-xs font-semibold text-ink-muted">Expirado</span>
                                @else
                                    <button
                                        type="button"
                                        data-copy-text="{{ route('invites.show', ['token' => $invite->token]) }}"
                                        class="btn btn-outline btn-sm"
                                    >
                                        Copiar link
                                    </button>
                                    <form method="POST" action="{{ route('nuclei.invites.destroy', [$nucleus, $invite]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm border-danger/30 bg-surface text-danger hover:bg-danger-bg">
                                            Revogar
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
