<x-layouts.app title="Localizações">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">Histórico de localizações</h1>
                @if ($nucleus)
                    <p class="mt-0.5 text-sm text-ink-muted">{{ $nucleus->name }}</p>
                @endif
            </div>

            <a href="{{ route('dashboard.index') }}" class="btn btn-outline">
                &larr; Voltar ao Dashboard
            </a>
        </div>

        @if (! $nucleus)
            <x-empty-state
                title="Sem núcleo ativo"
                description="Associe-se a um núcleo de cuidados para consultar o histórico de localizações."
            >
                <x-slot:action>
                    <a href="{{ route('home') }}" class="btn btn-primary">
                        Inserir código de convite
                    </a>
                </x-slot:action>
            </x-empty-state>
        @else
        <form method="GET" action="{{ route('locations.index') }}" class="card grid gap-4 p-5 sm:grid-cols-3 sm:items-end">
            <div>
                <label for="loc-from" class="form-label">Desde</label>
                <input id="loc-from" type="date" name="from" value="{{ $from }}" class="input">
            </div>
            <div>
                <label for="loc-to" class="form-label">Até</label>
                <input id="loc-to" type="date" name="to" value="{{ $to }}" class="input">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary flex-1">Filtrar</button>
                <a href="{{ route('locations.index') }}" class="btn btn-ghost">Limpar</a>
            </div>
        </form>

        @if ($records->isEmpty())
            <x-empty-state
                title="Sem registos de localização"
                description="Ainda não existem localizações registadas para o período selecionado."
            />
        @else
            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-border-subtle text-left text-sm">
                        <thead class="bg-canvas text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            <tr>
                                <th class="px-5 py-3">Data e hora</th>
                                <th class="px-5 py-3">Local</th>
                                <th class="px-5 py-3">Coordenadas</th>
                                <th class="px-5 py-3 text-right">Mapa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle bg-surface">
                            @foreach ($records as $record)
                                <tr>
                                    <td class="px-5 py-3.5 font-medium text-ink tabular-nums">
                                        {{ $record->recorded_at->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="px-5 py-3.5 font-semibold text-ink">
                                        {{ $record->location?->location_name ?? 'Desconhecido' }}
                                    </td>
                                    <td class="px-5 py-3.5 font-mono text-xs text-ink-muted tabular-nums">
                                        {{ number_format((float) $record->location?->latitude, 5) }}, {{ number_format((float) $record->location?->longitude, 5) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        @if ($record->location)
                                            <a
                                                href="https://www.openstreetmap.org/?mlat={{ $record->location->latitude }}&mlon={{ $record->location->longitude }}#map=16/{{ $record->location->latitude }}/{{ $record->location->longitude }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-xs font-semibold text-brand hover:underline"
                                            >
                                                Abrir mapa &rarr;
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
        @endif
    </div>
</x-layouts.app>
