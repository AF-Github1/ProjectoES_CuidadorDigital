@php
    use App\Enums\NotificationStatus;
    use App\Enums\NotificationType;
@endphp

<x-layouts.app title="Dashboard">
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">Dashboard</h1>
                @if ($nucleus)
                    <p class="mt-0.5 text-sm text-ink-muted">{{ $nucleus->name }}</p>
                @endif
            </div>

            @if ($nucleus)
                <div class="flex flex-wrap items-center gap-2">
                    @can('manageMetrics', $nucleus)
                        <a href="{{ route('metrics.create') }}" class="btn btn-outline btn-sm">
                            + Criar métrica
                        </a>
                    @endcan

                    <form method="GET" action="{{ route('dashboard.index') }}">
                        <select
                            name="range"
                            aria-label="Período do dashboard"
                            data-auto-submit
                            class="rounded-xl border border-border-subtle bg-surface px-3 py-2 text-xs font-semibold text-ink focus:border-brand focus:outline-none"
                        >
                            <option value="7" @selected($range === 7)>Últimos 7 dias</option>
                            <option value="14" @selected($range === 14)>Últimos 14 dias</option>
                            <option value="30" @selected($range === 30)>Últimos 30 dias</option>
                        </select>
                    </form>

                    <!-- Export Dropdown -->
                    <div class="relative" data-dropdown>
                        <button
                            type="button"
                            data-dropdown-toggle
                            aria-expanded="false"
                            class="btn btn-primary btn-sm"
                        >
                            &darr; Exportar
                        </button>
                        <div
                            data-dropdown-panel
                            class="hidden absolute right-0 z-20 mt-2 w-52 rounded-2xl border border-border-subtle bg-surface p-1.5 shadow-lg"
                        >
                            <a
                                href="{{ route('dashboard.export.csv', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                                class="block rounded-xl px-3 py-2 text-xs font-semibold text-ink hover:bg-brand-soft hover:text-brand"
                            >
                                Exportar CSV
                            </a>
                            <a
                                href="{{ route('dashboard.export.visual', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                                class="block rounded-xl px-3 py-2 text-xs font-semibold text-ink hover:bg-brand-soft hover:text-brand"
                            >
                                Relatório visual / PDF
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        @if (! $nucleus || ! $data)
            <x-empty-state
                title="Sem núcleo ativo"
                description="Aceite um convite ou crie um núcleo para visualizar indicadores de adesão e métricas biométricas."
            />
        @else
            @php
                $kpis = $data['kpis'];
                $primaryMetric = $kpis['primary_metric'];
                $canResolveAny = auth()->user()->can('resolveNotification', $nucleus);
                $canResolveOwnDose = auth()->user()->can('interactOwnDoseNotification', $nucleus);
            @endphp

            <!-- Top 3 KPI Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="card p-5">
                    <p class="text-xs font-semibold text-ink-muted">Adesão à medicação</p>
                    <p class="mt-2 text-3xl font-bold text-brand tabular-nums">{{ $kpis['adherence_pct'] }}%</p>
                    <p class="mt-1 text-xs text-ink-muted tabular-nums">
                        {{ $kpis['confirmed_doses'] }} de {{ $kpis['total_doses'] }} tomas
                    </p>
                </div>

                <div class="card p-5">
                    <p class="text-xs font-semibold text-ink-muted">Tomas perdidas</p>
                    <p class="mt-2 text-3xl font-bold text-warning tabular-nums">{{ $kpis['missed_doses'] }}</p>
                    <p class="mt-1 text-xs text-ink-muted tabular-nums">
                        {{ $kpis['missed_doses'] }} de {{ $kpis['total_doses'] }} tomas
                    </p>
                </div>

                <div class="card p-5">
                    <p class="text-xs font-semibold text-ink-muted">
                        {{ $primaryMetric ? $primaryMetric['name'] . ' médio' : 'Métrica principal' }}
                    </p>
                    @if ($primaryMetric && $primaryMetric['average'] !== null)
                        <p class="mt-2 text-3xl font-bold tabular-nums {{ $primaryMetric['is_irregular'] ? 'text-danger' : 'text-brand' }}">
                            {{ $primaryMetric['average'] }}{{ $primaryMetric['unit'] }}
                        </p>
                        <p class="mt-1 text-xs font-semibold {{ $primaryMetric['is_irregular'] ? 'text-danger' : 'text-brand' }}">
                            {{ $primaryMetric['status_label'] }}
                        </p>
                    @else
                        <p class="mt-2 text-2xl font-bold text-ink-muted">—</p>
                        <p class="mt-1 text-xs text-ink-muted">Sem leituras no período</p>
                    @endif
                </div>
            </div>

            <!-- Charts + Notifications -->
            <div class="grid gap-6 lg:grid-cols-12">
                <!-- Charts Column -->
                <div class="space-y-4 lg:col-span-7">
                    <x-chart
                        id="adherence-bar-chart"
                        title="Tomas por dia"
                        :config="$data['adherence_chart']"
                        height="h-64"
                    />

                    @foreach ($data['metric_charts'] as $index => $chartItem)
                        <x-chart
                            :id="'metric-line-chart-' . $index"
                            :title="$chartItem['title']"
                            :config="$chartItem['config']"
                            height="h-60"
                        />
                    @endforeach

                    <div class="card flex items-center justify-between p-4">
                        <div>
                            <p class="text-sm font-semibold text-ink">Localizações do utente</p>
                            <p class="text-xs text-ink-muted">Consulte o histórico cronológico de localizações registadas.</p>
                        </div>
                        <a href="{{ route('locations.index') }}" class="text-xs font-semibold text-brand hover:underline">
                            Ver histórico de localizações &rarr;
                        </a>
                    </div>
                </div>

                <!-- Notifications Column -->
                <div class="lg:col-span-5">
                    <section class="card p-5" data-tab-group>
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-ink">Notificações</h2>
                            <div role="tablist" class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    role="tab"
                                    data-tab-trigger="recentes"
                                    aria-selected="true"
                                    class="rounded-full border border-brand bg-brand-soft px-3 py-1 text-xs font-semibold text-brand"
                                >
                                    Recentes
                                </button>
                                <button
                                    type="button"
                                    role="tab"
                                    data-tab-trigger="alertas"
                                    aria-selected="false"
                                    class="rounded-full border border-border-subtle bg-surface px-3 py-1 text-xs font-semibold text-ink-muted"
                                >
                                    Alertas
                                </button>
                            </div>
                        </div>

                        @foreach (['recentes' => $data['recent_notifications'], 'alertas' => $data['alert_notifications']] as $tabKey => $items)
                            <div data-tab-panel="{{ $tabKey }}" class="{{ $tabKey === 'recentes' ? '' : 'hidden' }} mt-4 space-y-2.5">
                                @if ($items->isEmpty())
                                    <p class="py-6 text-center text-sm text-ink-muted">Sem notificações para mostrar.</p>
                                @else
                                    @foreach ($items as $item)
                                        @php
                                            $cardTone = match ($item->severity->value) {
                                                'critical' => 'border-danger-border/60 bg-danger-bg',
                                                'warning' => 'border-warning-border/60 bg-warning-bg',
                                                default => 'border-border-subtle bg-surface',
                                            };
                                            $isDoseNotif = in_array($item->event_type, [
                                                NotificationType::DoseDue,
                                                NotificationType::DoseReminder,
                                                NotificationType::DoseMissed,
                                            ], true);
                                            $canResolveItem = $item->status !== NotificationStatus::Resolved
                                                && ($canResolveAny || ($isDoseNotif && $canResolveOwnDose));
                                        @endphp
                                        <div class="rounded-xl border p-3.5 {{ $cardTone }}">
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="text-sm font-medium text-ink">{{ $item->message }}</p>
                                                <span class="shrink-0 text-[11px] text-ink-muted">
                                                    {{ $item->occurred_at->diffForHumans() }}
                                                </span>
                                            </div>
                                            <div class="mt-2 flex items-center justify-between gap-2">
                                                <span class="text-[11px] font-semibold text-ink-muted">
                                                    {{ $item->status->label() }}
                                                </span>

                                                @if ($canResolveItem)
                                                    <form method="POST" action="{{ route('notifications.update', $item) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="resolved">
                                                        <button
                                                            type="submit"
                                                            class="rounded-full bg-brand px-3 py-1 text-[11px] font-semibold text-white hover:bg-brand-hover"
                                                        >
                                                            Marcar como resolvido
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        @endforeach

                        <div class="mt-4 border-t border-border-subtle pt-3 text-center">
                            <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-brand hover:underline">
                                Ver todas as notificações &rarr;
                            </a>
                        </div>
                    </section>
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>
