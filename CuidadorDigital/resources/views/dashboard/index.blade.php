@php
    use App\Enums\NotificationStatus;
    use App\Enums\NotificationType;

    $isCustomRange = $isCustomRange ?? false;
    $isAllTime = $isAllTime ?? false;
    $exportParams = $isAllTime
        ? ['range' => 'all']
        : ['from' => $from->toDateString(), 'to' => $to->toDateString()];
    $unresolvedAlertsCount = $data
        ? $data['alert_notifications']->where('status', '!=', NotificationStatus::Resolved)->count()
        : 0;
    $requestedTab = request()->query('tab');
    $activeNotifTab = match ($requestedTab) {
        'recentes' => 'recentes',
        'alertas' => 'alertas',
        default => $unresolvedAlertsCount > 0 ? 'alertas' : 'recentes',
    };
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
                            @if ($isCustomRange)
                                <option value="" selected disabled>Período personalizado ({{ $range }} dias)</option>
                            @endif
                            <option value="7" @selected(! $isCustomRange && ! $isAllTime && $range === 7)>Últimos 7 dias</option>
                            <option value="14" @selected(! $isCustomRange && ! $isAllTime && $range === 14)>Últimos 14 dias</option>
                            <option value="30" @selected(! $isCustomRange && ! $isAllTime && $range === 30)>Últimos 30 dias</option>
                            <option value="all" @selected($isAllTime)>Todo o histórico</option>
                        </select>
                    </form>

                    <!-- Custom Date Range Picker -->
                    <div class="relative" data-dropdown>
                        <button
                            type="button"
                            data-dropdown-toggle
                            aria-expanded="false"
                            class="btn btn-outline btn-sm"
                        >
                            Datas
                        </button>
                        <div
                            data-dropdown-panel
                            class="hidden absolute right-0 z-20 mt-2 w-64 rounded-2xl border border-border-subtle bg-surface p-3 shadow-lg"
                        >
                            <form method="GET" action="{{ route('dashboard.index') }}" class="space-y-2.5">
                                <p class="text-xs font-bold text-ink">Intervalo personalizado</p>
                                <div>
                                    <label for="dashboard-from" class="block text-[11px] font-semibold text-ink-muted">De</label>
                                    <input
                                        id="dashboard-from"
                                        type="date"
                                        name="from"
                                        value="{{ $from->toDateString() }}"
                                        required
                                        class="mt-1 w-full rounded-xl border border-border-subtle bg-canvas px-2.5 py-1.5 text-xs text-ink focus:border-brand focus:outline-none"
                                    >
                                </div>
                                <div>
                                    <label for="dashboard-to" class="block text-[11px] font-semibold text-ink-muted">Até</label>
                                    <input
                                        id="dashboard-to"
                                        type="date"
                                        name="to"
                                        value="{{ $to->toDateString() }}"
                                        required
                                        class="mt-1 w-full rounded-xl border border-border-subtle bg-canvas px-2.5 py-1.5 text-xs text-ink focus:border-brand focus:outline-none"
                                    >
                                </div>
                                <p class="text-[11px] text-ink-muted">Até 366 dias por intervalo (use «Todo o histórico» para tudo).</p>
                                <button type="submit" class="btn btn-primary btn-sm w-full">
                                    Aplicar datas
                                </button>
                            </form>
                        </div>
                    </div>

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
                            class="hidden absolute right-0 z-20 mt-2 w-60 rounded-2xl border border-border-subtle bg-surface p-1.5 shadow-lg"
                        >
                            <a
                                href="{{ route('dashboard.export.csv', $exportParams) }}"
                                class="block rounded-xl px-3 py-2 text-xs font-semibold text-ink hover:bg-brand-soft hover:text-brand"
                            >
                                Exportar CSV
                            </a>
                            <a
                                href="{{ route('dashboard.export.visual', $exportParams) }}"
                                class="block rounded-xl px-3 py-2 text-xs font-semibold text-ink hover:bg-brand-soft hover:text-brand"
                            >
                                Relatório visual / PDF
                            </a>
                            @if (! $isAllTime)
                                <div class="my-1 border-t border-border-subtle"></div>
                                <a
                                    href="{{ route('dashboard.export.csv', ['range' => 'all']) }}"
                                    class="block rounded-xl px-3 py-2 text-xs font-semibold text-ink hover:bg-brand-soft hover:text-brand"
                                >
                                    CSV (todo o histórico)
                                </a>
                                <a
                                    href="{{ route('dashboard.export.visual', ['range' => 'all']) }}"
                                    class="block rounded-xl px-3 py-2 text-xs font-semibold text-ink hover:bg-brand-soft hover:text-brand"
                                >
                                    Relatório / PDF (todo o histórico)
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>

        @if (! $nucleus || ! $data)
            <x-empty-state
                title="Sem núcleo ativo"
                description="Selecione um núcleo ou aceite um convite para visualizar indicadores de adesão e métricas biométricas."
            >
                <x-slot:action>
                    <a href="{{ auth()->user()->isCaregiver() ? route('nuclei.index') : route('home') }}" class="btn btn-primary">
                        {{ auth()->user()->isCaregiver() ? 'Escolher núcleo' : 'Ir para Início' }}
                    </a>
                </x-slot:action>
            </x-empty-state>
        @else
            @php
                $kpis = $data['kpis'];
                $primaryMetric = $kpis['primary_metric'];
                $canResolveAny = auth()->user()->can('resolveNotification', $nucleus);
                $canResolveOwnDose = auth()->user()->can('interactOwnDoseNotification', $nucleus);
            @endphp

            <!-- PRIORITY #1: Urgent & Important Notifications FIRST (above charts!) -->
            <section
                class="card p-5 {{ $unresolvedAlertsCount > 0 ? 'border-danger-border/70 ring-1 ring-danger/10' : '' }}"
                data-tab-group
                data-bulk-notifications
                data-bulk-url="{{ route('notifications.bulk-update') }}"
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-base font-bold text-ink">Alertas e notificações prioritárias</h2>
                        @if ($unresolvedAlertsCount > 0)
                            <span data-urgent-alerts-pill class="inline-flex items-center rounded-full bg-danger px-2.5 py-0.5 text-xs font-bold text-white tabular-nums">
                                {{ $unresolvedAlertsCount }} por resolver
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div role="tablist" class="flex items-center gap-1.5">
                            <button
                                type="button"
                                role="tab"
                                data-tab-trigger="alertas"
                                aria-selected="{{ $activeNotifTab === 'alertas' ? 'true' : 'false' }}"
                                class="rounded-full border px-3 py-1 text-xs font-semibold {{ $activeNotifTab === 'alertas' ? 'border-brand bg-brand-soft text-brand' : 'border-border-subtle bg-surface text-ink-muted' }}"
                            >
                                Alertas
                            </button>
                            <button
                                type="button"
                                role="tab"
                                data-tab-trigger="recentes"
                                aria-selected="{{ $activeNotifTab === 'recentes' ? 'true' : 'false' }}"
                                class="rounded-full border px-3 py-1 text-xs font-semibold {{ $activeNotifTab === 'recentes' ? 'border-brand bg-brand-soft text-brand' : 'border-border-subtle bg-surface text-ink-muted' }}"
                            >
                                Recentes
                            </button>
                        </div>
                        <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-brand hover:underline">
                            Ver todas &rarr;
                        </a>
                    </div>
                </div>

                @if ($canResolveAny || $canResolveOwnDose)
                    <div data-bulk-toolbar class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-border-subtle bg-canvas px-3.5 py-2 text-xs">
                        <label class="inline-flex cursor-pointer items-center gap-2 font-semibold text-ink">
                            <input
                                type="checkbox"
                                data-bulk-select-all
                                class="h-4 w-4 rounded border-border text-brand focus:ring-brand"
                            >
                            <span>Selecionar todos</span>
                        </label>

                        <div class="flex flex-wrap items-center gap-2">
                            <span data-bulk-count class="text-ink-muted">0 selecionados</span>
                            <button
                                type="button"
                                data-bulk-action="resolve"
                                disabled
                                class="rounded-full bg-brand px-3 py-1 text-xs font-semibold text-white transition-opacity hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-45"
                            >
                                Marcar como resolvidos
                            </button>
                            @if ($canResolveAny)
                                <button
                                    type="button"
                                    data-bulk-action="clear"
                                    disabled
                                    class="rounded-full border border-danger/40 bg-surface px-3 py-1 text-xs font-semibold text-danger transition-opacity hover:bg-danger-bg disabled:cursor-not-allowed disabled:opacity-45"
                                >
                                    Limpar selecionados
                                </button>
                            @endif
                        </div>
                    </div>
                @endif

                @foreach (['alertas' => $data['alert_notifications'], 'recentes' => $data['recent_notifications']] as $tabKey => $items)
                    <div data-tab-panel="{{ $tabKey }}" class="{{ $tabKey === $activeNotifTab ? '' : 'hidden' }} mt-4 grid gap-2.5 md:grid-cols-2">
                        @if ($items->isEmpty())
                            <p class="col-span-full py-5 text-center text-sm text-ink-muted">Sem notificações para mostrar.</p>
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
                                        NotificationType::DoseConfirmed,
                                    ], true);
                                    $canResolveItem = $item->status !== NotificationStatus::Resolved
                                        && ($canResolveAny || ($isDoseNotif && $canResolveOwnDose));
                                    $canSelectItem = $canResolveAny || $canResolveItem;
                                @endphp
                                <div
                                    data-notification-card="{{ $item->id }}"
                                    data-notification-status="{{ $item->status->value }}"
                                    class="flex flex-col justify-between rounded-xl border p-3.5 transition-opacity {{ $cardTone }}"
                                >
                                    <div class="flex items-start gap-2.5">
                                        @if ($canSelectItem)
                                            <input
                                                type="checkbox"
                                                data-bulk-checkbox
                                                value="{{ $item->id }}"
                                                aria-label="Selecionar notificação {{ $item->id }}"
                                                class="mt-0.5 h-4 w-4 shrink-0 rounded border-border text-brand focus:ring-brand"
                                            >
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="text-sm font-medium text-ink">{{ $item->message }}</p>
                                                <span class="shrink-0 text-[11px] text-ink-muted">
                                                    {{ $item->occurred_at->diffForHumans() }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-2.5 flex items-center justify-between gap-2 pl-6">
                                        <span data-notification-status-label class="rounded-full bg-surface/80 px-2.5 py-0.5 text-[11px] font-semibold text-ink-muted">
                                            {{ $item->status->label() }}
                                        </span>

                                        @if ($canResolveItem)
                                            <form
                                                method="POST"
                                                action="{{ route('notifications.update', $item) }}"
                                                data-ajax-resolve-notification="{{ $item->id }}"
                                            >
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
            </section>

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

            <!-- Charts & Location History -->
            <div class="space-y-4">
                <div class="grid gap-4 lg:grid-cols-2">
                    <x-chart
                        id="adherence-bar-chart"
                        title="Tomas por dia"
                        :config="$data['adherence_chart']"
                        height="h-64"
                    />

                    @foreach ($data['metric_charts'] as $index => $chartItem)
                        @if ($chartItem['has_records'] ?? true)
                            <x-chart
                                :id="'metric-line-chart-' . $index"
                                :title="$chartItem['title']"
                                :config="$chartItem['config']"
                                height="h-64"
                            />
                        @else
                            <div class="card p-5">
                                <h3 class="text-base font-semibold text-ink">{{ $chartItem['title'] }}</h3>
                                <p class="mt-3 py-8 text-center text-sm text-ink-muted">
                                    Sem leituras registadas no período selecionado.
                                </p>
                            </div>
                        @endif
                    @endforeach
                </div>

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
        @endif
    </div>
</x-layouts.app>
