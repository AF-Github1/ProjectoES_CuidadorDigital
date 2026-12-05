<x-layouts.app title="Canais externos">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">Canais externos</h1>
                <p class="mt-0.5 text-sm text-ink-muted">{{ $nucleus->name }}</p>
            </div>
            <a href="{{ route('settings.index') }}" class="btn btn-outline btn-sm">&larr; Voltar</a>
        </div>

        <form method="POST" action="{{ route('settings.channels.store') }}" class="card grid gap-4 p-6 sm:grid-cols-3" novalidate>
            @csrf

            <div>
                <label for="channel-type" class="form-label">Tipo de canal</label>
                <select id="channel-type" name="channel_type" class="input">
                    <option value="email" @selected(old('channel_type') === 'email')>E-mail</option>
                    <option value="webhook" @selected(old('channel_type') === 'webhook')>Webhook</option>
                    <option value="whatsapp" @selected(old('channel_type') === 'whatsapp')>WhatsApp (Webhook)</option>
                </select>
                @error('channel_type') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="channel-label" class="form-label">Etiqueta (opcional)</label>
                <input id="channel-label" type="text" name="label" value="{{ old('label') }}" placeholder="Ex: E-mail de família" class="input">
                @error('label') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="channel-address" class="form-label">Endereço / URL</label>
                <input id="channel-address" type="text" name="address" value="{{ old('address') }}" required placeholder="alertas@exemplo.pt ou https://..." class="input {{ $errors->has('address') ? 'input-error' : '' }}">
                @error('address') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-3 flex justify-end">
                <button type="submit" class="btn btn-primary">Adicionar canal</button>
            </div>
        </form>

        <section class="card p-6">
            <h2 class="text-base font-bold text-ink">Canais configurados</h2>

            @if ($channels->isEmpty())
                <p class="mt-3 text-sm text-ink-muted">Nenhum canal externo configurado.</p>
            @else
                <div class="mt-4 divide-y divide-border-subtle">
                    @foreach ($channels as $channel)
                        <div class="flex flex-col gap-3 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="font-semibold text-ink">
                                    {{ $channel->label ?: $channel->channel_type->label() }}
                                    <span class="ml-1 rounded-full bg-brand-soft px-2 py-0.5 text-[11px] font-semibold text-brand">
                                        {{ $channel->channel_type->label() }}
                                    </span>
                                </p>
                                <p class="text-xs text-ink-muted break-all">{{ $channel->address }}</p>
                                @if ($channel->last_error)
                                    <p class="mt-1 text-xs font-medium text-danger">Último erro: {{ $channel->last_error }}</p>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('settings.channels.test', $channel) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline btn-sm">Testar</button>
                                </form>

                                <form method="POST" action="{{ route('settings.channels.destroy', $channel) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm border-danger/30 bg-surface text-danger hover:bg-danger-bg">
                                        Remover
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
