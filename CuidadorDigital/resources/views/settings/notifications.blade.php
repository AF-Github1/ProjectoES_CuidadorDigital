<x-layouts.app title="Notificações e alertas">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">Configurações de notificações</h1>
                <p class="mt-0.5 text-sm text-ink-muted">{{ $nucleus->name }}</p>
            </div>
            <a href="{{ route('settings.index') }}" class="btn btn-outline btn-sm">&larr; Voltar</a>
        </div>

        <div class="card flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-bold text-ink">Notificações do navegador</h2>
                <p class="text-xs text-ink-muted">Receba alertas nativos no dispositivo mesmo quando o separador está em segundo plano.</p>
            </div>
            <button type="button" data-enable-browser-notifications class="btn btn-outline btn-sm">
                Ativar notificações do navegador
            </button>
        </div>

        <form method="POST" action="{{ route('settings.notifications.update') }}" class="card space-y-5 p-6" novalidate>
            @csrf
            @method('PATCH')

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="cfg-nucleus-name" class="form-label">Nome do núcleo</label>
                    <input
                        id="cfg-nucleus-name"
                        type="text"
                        name="nucleus_name"
                        value="{{ old('nucleus_name', $nucleus->name) }}"
                        @disabled(! $canManageConfig)
                        class="input"
                    >
                    @error('nucleus_name') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="cfg-interval" class="form-label">Intervalo entre lembretes (minutos)</label>
                    <input
                        id="cfg-interval"
                        type="number"
                        min="1"
                        max="120"
                        name="notification_interval_minutes"
                        value="{{ old('notification_interval_minutes', $config?->notification_interval_minutes ?? 10) }}"
                        @disabled(! $canManageConfig)
                        required
                        class="input tabular-nums"
                    >
                    @error('notification_interval_minutes') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="cfg-retries" class="form-label">Número de tentativas antes de escalar</label>
                    <input
                        id="cfg-retries"
                        type="number"
                        min="1"
                        max="10"
                        name="notification_retries"
                        value="{{ old('notification_retries', $config?->notification_retries ?? 3) }}"
                        @disabled(! $canManageConfig)
                        required
                        class="input tabular-nums"
                    >
                    @error('notification_retries') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="cfg-timeout" class="form-label">Tempo limite do dispositivo sem sinal (minutos)</label>
                    <input
                        id="cfg-timeout"
                        type="number"
                        min="5"
                        max="1440"
                        name="device_timeout_minutes"
                        value="{{ old('device_timeout_minutes', $config?->device_timeout_minutes ?? 30) }}"
                        @disabled(! $canManageConfig)
                        required
                        class="input tabular-nums"
                    >
                    @error('device_timeout_minutes') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            @if ($canManageConfig)
                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary">Guardar configurações</button>
                </div>
            @else
                <p class="text-xs text-ink-muted">Apenas administradores com permissão completa podem alterar estas configurações.</p>
            @endif
        </form>
    </div>
</x-layouts.app>
