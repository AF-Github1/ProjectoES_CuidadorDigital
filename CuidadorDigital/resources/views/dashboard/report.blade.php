<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Relatório de Saúde — {{ $nucleus->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
        }
    </style>
</head>
<body class="bg-canvas p-6 text-ink">
    <div class="mx-auto max-w-4xl space-y-6 rounded-2xl border border-border-subtle bg-surface p-8">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-border-subtle pb-5">
            <div class="flex items-center gap-3">
                <x-logo class="h-10 w-10" />
                <div>
                    <h1 class="text-xl font-bold text-ink">Relatório de Acompanhamento — {{ $nucleus->name }}</h1>
                    <p class="text-xs text-ink-muted">
                        Período: {{ $from->format('d/m/Y') }} a {{ $to->format('d/m/Y') }}@if (! empty($isAllTime)) (Todo o histórico)@endif · Gerado em {{ now()->format('d/m/Y H:i') }}
                    </p>
                </div>
            </div>

            <div class="no-print flex items-center gap-2">
                <a href="{{ ! empty($isAllTime) ? route('dashboard.index', ['range' => 'all']) : route('dashboard.index', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-ghost btn-sm">Voltar</a>
                <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">
                    Imprimir / Guardar PDF
                </button>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-4">
            <div class="rounded-xl border border-border-subtle p-4">
                <p class="text-xs text-ink-muted">Adesão à medicação</p>
                <p class="mt-1 text-2xl font-bold text-brand tabular-nums">{{ $kpis['adherence_pct'] }}%</p>
            </div>
            <div class="rounded-xl border border-border-subtle p-4">
                <p class="text-xs text-ink-muted">Tomas confirmadas</p>
                <p class="mt-1 text-2xl font-bold text-ink tabular-nums">{{ $kpis['confirmed_doses'] }} / {{ $kpis['total_doses'] }}</p>
            </div>
            <div class="rounded-xl border border-border-subtle p-4">
                <p class="text-xs text-ink-muted">Tomas perdidas</p>
                <p class="mt-1 text-2xl font-bold text-warning tabular-nums">{{ $kpis['missed_doses'] }}</p>
            </div>
        </div>

        <section>
            <h2 class="text-base font-bold text-ink">Inventário atual</h2>
            <table class="mt-2 w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-border-subtle text-ink-muted">
                        <th class="py-2">Medicamento</th>
                        <th class="py-2">Stock</th>
                        <th class="py-2">Mínimo</th>
                        <th class="py-2">Estado</th>
                        <th class="py-2">Validade</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($medications as $med)
                        <tr>
                            <td class="py-2 font-semibold text-ink">{{ $med->name }}</td>
                            <td class="py-2 tabular-nums">{{ $med->total_quantity }} {{ $med->unit_type }}</td>
                            <td class="py-2 tabular-nums">{{ $med->min_quantity }}</td>
                            <td class="py-2">{{ $med->status->label() }}</td>
                            <td class="py-2 tabular-nums">{{ $med->expiry_date?->format('d/m/Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-4 text-center text-ink-muted">Sem medicamentos registados neste núcleo.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section>
            <h2 class="text-base font-bold text-ink">Registo de tomas no período</h2>
            <table class="mt-2 w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-border-subtle text-ink-muted">
                        <th class="py-2">Agendada para</th>
                        <th class="py-2">Medicamento</th>
                        <th class="py-2">Estado</th>
                        <th class="py-2">Confirmada em</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($dose_logs as $log)
                        <tr>
                            <td class="py-2 tabular-nums">{{ $log->scheduled_for->format('d/m/Y H:i') }}</td>
                            <td class="py-2 font-medium">{{ $log->medication?->name }}</td>
                            <td class="py-2">{{ $log->status->label() }}</td>
                            <td class="py-2 tabular-nums">{{ $log->consumed_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-4 text-center text-ink-muted">Sem tomas registadas no período selecionado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section>
            <h2 class="text-base font-bold text-ink">Leituras biométricas no período</h2>
            <table class="mt-2 w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-border-subtle text-ink-muted">
                        <th class="py-2">Data e hora</th>
                        <th class="py-2">Métrica</th>
                        <th class="py-2">Valor</th>
                        <th class="py-2">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($metric_records as $record)
                        <tr>
                            <td class="py-2 tabular-nums">{{ $record->recorded_at->format('d/m/Y H:i') }}</td>
                            <td class="py-2 font-medium">{{ $record->metricConfig?->metric_type ?? '—' }}</td>
                            <td class="py-2 tabular-nums">{{ rtrim(rtrim(number_format((float) $record->value, 2, '.', ''), '0'), '.') }} {{ $record->unit }}</td>
                            <td class="py-2 font-semibold {{ $record->is_irregular ? 'text-danger' : 'text-brand' }}">
                                {{ $record->is_irregular ? 'Alerta' : 'Normal' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-4 text-center text-ink-muted">Sem leituras biométricas registadas no período selecionado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
</body>
</html>
