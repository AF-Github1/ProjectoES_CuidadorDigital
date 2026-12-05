@extends('layouts.app')

@section('title', 'Painel de administração — Alugueres Construção Civil Lda.')

@section('content')
    @php
        $fmtMoney = fn (float $v): string => number_format($v, 2, ',', '.') . ' €';
        $nextDir = fn (string $col): string => ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
        $sortMark = fn (string $col): string => $sort === $col ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
        $ariaSort = fn (string $col): string => $sort === $col ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none';
        $alertsTotal = $overdueTotalCount + $pendingOrdersTotalCount;
        $tabButtonClass = fn (string $name): string => $activeTab === $name
            ? 'border-brand-500 bg-secondary text-white'
            : 'border-stone-300 bg-surface text-ink hover:border-brand-500';
    @endphp

    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Painel de administração'],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Gestão operacional</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                Painel de administração
            </h1>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.equipment.index') }}" class="btn btn-ghost btn-sm">Inventário</a>
            <a href="{{ route('admin.actions.index') }}" class="btn btn-ghost btn-sm">Registo de ações</a>
        </div>
    </div>

    <div data-tab-group>
        {{-- Priority Alerts Strip (read-only informational overview) --}}
        <section aria-label="Resumo de alertas prioritários" class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="card border-t-4 {{ $overdueTotalCount > 0 ? 'border-t-status-overdue' : 'border-t-brand-500' }} p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Alugueres em atraso</p>
                <p class="mt-1.5 font-display text-2xl font-bold {{ $overdueTotalCount > 0 ? 'text-status-overdue' : 'text-ink' }}">
                    {{ $overdueTotalCount }}
                </p>
                <p class="mt-1 text-xs text-ink-muted">Na sua fila visível</p>
            </div>

            <div class="card border-t-4 border-t-brand-500 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Pedidos pendentes</p>
                <p class="mt-1.5 font-display text-2xl font-bold {{ $pendingOrdersTotalCount > 0 ? 'text-brand-700' : 'text-ink' }}">
                    {{ $pendingOrdersTotalCount }}
                </p>
                <p class="mt-1 text-xs text-ink-muted">Assistência &amp; prolongamentos</p>
            </div>

            <div class="card border-t-4 border-t-secondary p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Em tratamento por si</p>
                <p class="mt-1.5 font-display text-2xl font-bold text-ink">
                    {{ $myClaimedCount }}
                </p>
                <p class="mt-1 text-xs text-ink-muted">Tickets sob a sua gestão</p>
            </div>

            <div class="card border-t-4 border-t-stone-400 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Alugueres ativos</p>
                <p class="mt-1.5 font-display text-2xl font-bold text-ink">
                    {{ $counts['active'] }}
                </p>
                <p class="mt-1 text-xs text-ink-muted">Frota disponível hoje: {{ $fleet['available'] }}/{{ $fleet['total'] }}</p>
            </div>
        </section>

        {{-- Instant Switching Tab Bar --}}
        <div role="tablist" aria-label="Secções do painel de administração" class="mb-6 flex flex-wrap gap-2 border-b-2 border-secondary pb-3">
            <button
                type="button"
                id="admin-tab-alerts"
                role="tab"
                data-tab-trigger="alerts"
                aria-controls="admin-panel-alerts"
                aria-selected="{{ $activeTab === 'alerts' ? 'true' : 'false' }}"
                tabindex="{{ $activeTab === 'alerts' ? '0' : '-1' }}"
                class="inline-flex items-center gap-2 border-2 px-4 py-2 text-xs font-bold uppercase tracking-wider transition-colors {{ $tabButtonClass('alerts') }}"
            >
                <span>Alertas &amp; Tickets</span>
                <span class="bg-brand-500 px-1.5 py-0.5 text-[11px] font-bold text-secondary">{{ $alertsTotal }}</span>
            </button>

            <button
                type="button"
                id="admin-tab-stats"
                role="tab"
                data-tab-trigger="stats"
                aria-controls="admin-panel-stats"
                aria-selected="{{ $activeTab === 'stats' ? 'true' : 'false' }}"
                tabindex="{{ $activeTab === 'stats' ? '0' : '-1' }}"
                class="inline-flex items-center gap-2 border-2 px-4 py-2 text-xs font-bold uppercase tracking-wider transition-colors {{ $tabButtonClass('stats') }}"
            >
                <span>Estatísticas</span>
                @if ($selectedCategory)
                    <span class="bg-brand-500 px-1.5 py-0.5 text-[10px] font-bold text-secondary">{{ $selectedCategory->name }}</span>
                @endif
            </button>

            <button
                type="button"
                id="admin-tab-clients"
                role="tab"
                data-tab-trigger="clients"
                aria-controls="admin-panel-clients"
                aria-selected="{{ $activeTab === 'clients' ? 'true' : 'false' }}"
                tabindex="{{ $activeTab === 'clients' ? '0' : '-1' }}"
                class="inline-flex items-center gap-2 border-2 px-4 py-2 text-xs font-bold uppercase tracking-wider transition-colors {{ $tabButtonClass('clients') }}"
            >
                <span>Clientes</span>
                <span class="border border-current/30 px-1.5 py-0.5 text-[11px]">{{ $clients->total() }}</span>
            </button>

            <button
                type="button"
                id="admin-tab-rentals"
                role="tab"
                data-tab-trigger="rentals"
                aria-controls="admin-panel-rentals"
                aria-selected="{{ $activeTab === 'rentals' ? 'true' : 'false' }}"
                tabindex="{{ $activeTab === 'rentals' ? '0' : '-1' }}"
                class="inline-flex items-center gap-2 border-2 px-4 py-2 text-xs font-bold uppercase tracking-wider transition-colors {{ $tabButtonClass('rentals') }}"
            >
                <span>Alugueres</span>
                <span class="border border-current/30 px-1.5 py-0.5 text-[11px]">{{ $recentRentals->count() }}</span>
            </button>

            <button
                type="button"
                id="admin-tab-orders"
                role="tab"
                data-tab-trigger="orders"
                aria-controls="admin-panel-orders"
                aria-selected="{{ $activeTab === 'orders' ? 'true' : 'false' }}"
                tabindex="{{ $activeTab === 'orders' ? '0' : '-1' }}"
                class="inline-flex items-center gap-2 border-2 px-4 py-2 text-xs font-bold uppercase tracking-wider transition-colors {{ $tabButtonClass('orders') }}"
            >
                <span>Pedidos</span>
                <span class="border border-current/30 px-1.5 py-0.5 text-[11px]">{{ $recentOrders->count() }}</span>
            </button>
        </div>

        {{-- TAB 1: ALERTS & TICKETS (Default visible at top) --}}
        <section
            id="admin-panel-alerts"
            role="tabpanel"
            aria-labelledby="admin-tab-alerts"
            data-tab-panel="alerts"
            class="space-y-6 {{ $activeTab === 'alerts' ? '' : 'hidden' }}"
        >
            <div class="card flex flex-col items-start justify-between gap-4 border-l-4 border-l-brand-500 p-4 sm:flex-row sm:items-center">
                <div class="text-xs text-ink-muted">
                    <p class="font-semibold text-ink">Gestão de tickets de alertas e atrasos</p>
                    <p class="mt-0.5">
                        Assuma tickets para indicar que estão em tratamento e ocultá-los dos outros administradores. Tickets sem resolução regressam automaticamente à lista de espera após 7 dias.
                    </p>
                </div>

                @if ($admin->isFull())
                    <div class="flex shrink-0 items-center gap-2">
                        @if ($showClaimed)
                            <a
                                href="{{ route('admin.dashboard', array_merge(request()->except('show_claimed'), ['tab' => 'alerts'])) }}"
                                class="btn btn-secondary text-xs"
                            >
                                Ocultar atribuídos a outros
                            </a>
                        @else
                            <a
                                href="{{ route('admin.dashboard', array_merge(request()->query(), ['tab' => 'alerts', 'show_claimed' => 1])) }}"
                                class="btn btn-ghost text-xs"
                            >
                                Mostrar atribuídos a outros ({{ $hiddenClaimedCount }})
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                {{-- Overdue Rentals Ticket Queue --}}
                <x-card>
                    <x-slot:header>
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="font-display text-lg font-bold text-ink">
                                Alugueres em atraso ({{ $overdueTotalCount }})
                            </h2>
                            <a href="{{ route('admin.rentals.index', ['overdue' => 1]) }}" class="text-xs font-semibold text-brand-700 hover:underline">
                                Ver todos →
                            </a>
                        </div>
                    </x-slot:header>

                    @if ($overdueRentals->isEmpty())
                        <p class="text-sm text-ink-muted">Sem alugueres em atraso visíveis na sua fila neste momento.</p>
                    @else
                        <ul class="divide-y divide-stone-200 text-sm">
                            @foreach ($overdueRentals as $rental)
                                @php
                                    $daysOverdue = (int) $rental->max_return_date->startOfDay()->diffInDays(today()->startOfDay());
                                    $claimedByMe = $rental->isClaimedBy($admin);
                                    $claimedByOther = $rental->isClaimedByOther($admin);
                                    $daysLeft = $rental->claimed_at
                                        ? max(1, (int) ceil(now()->diffInDays($rental->claimed_at->copy()->addDays(\App\Models\RentalRecord::CLAIM_TTL_DAYS), false)))
                                        : \App\Models\RentalRecord::CLAIM_TTL_DAYS;
                                    $rentalCategories = $rental->equipment->pluck('category.name')->filter()->unique()->values();
                                @endphp
                                <li class="space-y-2 py-3 first:pt-0 last:pb-0">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <a href="{{ route('admin.rentals.show', $rental) }}" class="font-semibold text-ink hover:text-brand-700 hover:underline">
                                                Aluguer #{{ $rental->id_record }}
                                            </a>
                                            <span class="ml-2 text-xs font-semibold text-status-overdue">
                                                ({{ $daysOverdue }} {{ $daysOverdue === 1 ? 'dia' : 'dias' }} de atraso)
                                            </span>
                                            <p class="text-xs text-ink-muted">
                                                {{ $rental->client?->name ?? '—' }} · Limite: {{ $rental->max_return_date->format('d/m/Y') }}
                                            </p>
                                            @if ($rentalCategories->isNotEmpty())
                                                <p class="mt-0.5 text-[11px] text-ink-muted">
                                                    Categorias: {{ $rentalCategories->implode(', ') }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-badge status="overdue" label="Em atraso" />
                                            @if ($claimedByMe)
                                                <span class="border border-brand-500 bg-brand-50 px-2 py-0.5 text-[11px] font-bold text-brand-800">
                                                    Em tratamento por si · {{ $daysLeft }}d
                                                </span>
                                            @elseif ($claimedByOther)
                                                <span class="border border-stone-400 bg-accent-100 px-2 py-0.5 text-[11px] font-semibold text-ink">
                                                    Atribuído a {{ $rental->claimedBy?->name ?? 'outro admin' }}
                                                </span>
                                            @else
                                                <span class="border border-stone-300 bg-surface px-2 py-0.5 text-[11px] font-medium text-ink-muted">
                                                    Lista de espera
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 pt-1">
                                        @can('admin.process-rentals')
                                            @if (! $claimedByMe)
                                                <form method="POST" action="{{ route('admin.tickets.rentals.claim', $rental) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-primary btn-sm">Assumir</button>
                                                </form>
                                            @endif

                                            @if ($claimedByMe || ($claimedByOther && $admin->isFull()))
                                                <form method="POST" action="{{ route('admin.tickets.rentals.release', $rental) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-ghost btn-sm">Libertar</button>
                                                </form>
                                            @endif

                                            <button
                                                type="button"
                                                data-modal-open="resolve-overdue-rental-{{ $rental->id_record }}"
                                                class="btn btn-danger btn-sm"
                                            >
                                                Forçar devolução
                                            </button>
                                        @endcan

                                        <a href="{{ route('admin.rentals.show', $rental) }}" class="btn btn-secondary btn-sm">
                                            Ver
                                        </a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>

                {{-- Pending Orders Ticket Queue --}}
                <x-card>
                    <x-slot:header>
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="font-display text-lg font-bold text-ink">
                                Pedidos pendentes ({{ $pendingOrdersTotalCount }})
                            </h2>
                            <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="text-xs font-semibold text-brand-700 hover:underline">
                                Ver todos →
                            </a>
                        </div>
                    </x-slot:header>

                    @if ($pendingOrders->isEmpty())
                        <p class="text-sm text-ink-muted">Sem pedidos pendentes visíveis na sua fila neste momento.</p>
                    @else
                        <ul class="divide-y divide-stone-200 text-sm">
                            @foreach ($pendingOrders as $order)
                                @php
                                    $claimedByMe = $order->isClaimedBy($admin);
                                    $claimedByOther = $order->isClaimedByOther($admin);
                                    $daysLeft = $order->claimed_at
                                        ? max(1, (int) ceil(now()->diffInDays($order->claimed_at->copy()->addDays(\App\Models\Order::CLAIM_TTL_DAYS), false)))
                                        : \App\Models\Order::CLAIM_TTL_DAYS;
                                    $orderCategories = $order->rental?->equipment->pluck('category.name')->filter()->unique()->values() ?? collect();
                                @endphp
                                <li class="space-y-2 py-3 first:pt-0 last:pb-0">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-ink hover:text-brand-700 hover:underline">
                                                Pedido #{{ $order->id }} ({{ $order->type === 'extension' ? 'Prolongamento' : 'Assistência' }})
                                            </a>
                                            <p class="text-xs text-ink-muted">
                                                {{ $order->client?->name ?? '—' }} · Aluguer #{{ $order->id_record }}
                                            </p>
                                            @if ($orderCategories->isNotEmpty())
                                                <p class="mt-0.5 text-[11px] text-ink-muted">
                                                    Categorias: {{ $orderCategories->implode(', ') }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-badge :status="$order->status" />
                                            @if ($claimedByMe)
                                                <span class="border border-brand-500 bg-brand-50 px-2 py-0.5 text-[11px] font-bold text-brand-800">
                                                    Em tratamento por si · {{ $daysLeft }}d
                                                </span>
                                            @elseif ($claimedByOther)
                                                <span class="border border-stone-400 bg-accent-100 px-2 py-0.5 text-[11px] font-semibold text-ink">
                                                    Atribuído a {{ $order->claimedBy?->name ?? 'outro admin' }}
                                                </span>
                                            @else
                                                <span class="border border-stone-300 bg-surface px-2 py-0.5 text-[11px] font-medium text-ink-muted">
                                                    Lista de espera
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 pt-1">
                                        @can('admin.process-rentals')
                                            @if (! $claimedByMe)
                                                <form method="POST" action="{{ route('admin.tickets.orders.claim', $order) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-primary btn-sm">Assumir</button>
                                                </form>
                                            @endif

                                            @if ($claimedByMe || ($claimedByOther && $admin->isFull()))
                                                <form method="POST" action="{{ route('admin.tickets.orders.release', $order) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-ghost btn-sm">Libertar</button>
                                                </form>
                                            @endif

                                            <button
                                                type="button"
                                                data-modal-open="resolve-pending-order-{{ $order->id }}"
                                                class="btn btn-danger btn-sm"
                                            >
                                                Encerrar pedido
                                            </button>
                                        @endcan

                                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-secondary btn-sm">
                                            Gerir
                                        </a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </div>
        </section>

        {{-- TAB 2: STATISTICS (Category-filtered KPIs + Charts) --}}
        <section
            id="admin-panel-stats"
            role="tabpanel"
            aria-labelledby="admin-tab-stats"
            data-tab-panel="stats"
            class="space-y-6 {{ $activeTab === 'stats' ? '' : 'hidden' }}"
        >
            {{-- Category & Equipment Status Filter Bar --}}
            <form method="GET" action="{{ route('admin.dashboard') }}" class="card flex flex-wrap items-end justify-between gap-4 p-4">
                <input type="hidden" name="tab" value="stats">
                <input type="hidden" name="eq_filter" value="1">
                <div class="flex flex-wrap items-end gap-4">
                    <div class="w-full sm:w-auto">
                        <label for="stats-category-filter" class="form-label">Filtrar indicadores por categoria</label>
                        <select id="stats-category-filter" name="category" class="input mt-1 w-full sm:w-64">
                            <option value="">Todas as categorias (global)</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id_category }}" @selected($categoryId === $cat->id_category)>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <fieldset class="flex flex-col gap-1">
                        <legend class="form-label">Estado do equipamento nos gráficos</legend>
                        <div class="mt-1 flex flex-wrap items-center gap-4">
                            <label for="stats-include-active" class="inline-flex cursor-pointer items-center gap-2 text-sm text-ink">
                                <input
                                    id="stats-include-active"
                                    type="checkbox"
                                    name="include_active"
                                    value="1"
                                    @checked($includeActive)
                                    class="h-4 w-4 border-stone-300 accent-brand-500"
                                >
                                <span>Ativos</span>
                            </label>
                            <label for="stats-include-discarded" class="inline-flex cursor-pointer items-center gap-2 text-sm text-ink">
                                <input
                                    id="stats-include-discarded"
                                    type="checkbox"
                                    name="include_discarded"
                                    value="1"
                                    @checked($includeDiscarded)
                                    class="h-4 w-4 border-stone-300 accent-brand-500"
                                >
                                <span>Descartados (histórico)</span>
                            </label>
                        </div>
                    </fieldset>

                    <button type="submit" class="btn btn-primary btn-sm">Aplicar filtro</button>
                    @if ($selectedCategory || ! $includeActive || ! $includeDiscarded)
                        <a href="{{ route('admin.dashboard', ['tab' => 'stats']) }}" class="btn btn-ghost btn-sm">
                            Limpar filtro
                        </a>
                    @endif
                </div>

                <p class="text-xs text-ink-muted">
                    @if (! $includeActive && ! $includeDiscarded)
                        <strong class="text-status-overdue">Nenhum estado selecionado</strong> — os gráficos não apresentam séries até selecionar ativos e/ou descartados.
                    @elseif ($includeActive && ! $includeDiscarded)
                        A mostrar apenas <strong class="text-ink">equipamentos ativos</strong>{{ $selectedCategory ? ' na categoria ' . $selectedCategory->name : '' }}.
                    @elseif (! $includeActive && $includeDiscarded)
                        A mostrar apenas <strong class="text-ink">equipamentos descartados (histórico)</strong>{{ $selectedCategory ? ' na categoria ' . $selectedCategory->name : '' }}.
                    @elseif ($selectedCategory)
                        A analisar <strong class="text-ink">ativos e descartados</strong> na categoria <strong class="text-ink">{{ $selectedCategory->name }}</strong>.
                    @else
                        A acompanhar <strong class="text-ink">equipamentos ativos e descartados</strong> em simultâneo nos gráficos.
                    @endif
                </p>
            </form>

            {{-- Fleet & Operational Stat Cards --}}
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                <x-stat-card label="Frota total" :value="(string) $fleet['total']" :subtitle="$selectedCategory ? $selectedCategory->name : 'Equipamentos registados'" />
                <x-stat-card label="Disponíveis hoje" :value="(string) $fleet['available']" subtitle="Prontos a alugar" />
                <x-stat-card label="Alugados hoje" :value="(string) $fleet['rented']" subtitle="Em utilização ou reserva" />
                <x-stat-card label="Em manutenção" :value="(string) $fleet['maintenance']" subtitle="Indisponibilidade registada" />
                <x-stat-card label="Alugueres ativos" :value="(string) $counts['active']" subtitle="Em curso" />

                <div class="card border-t-4 {{ $counts['overdue'] > 0 ? 'border-t-status-overdue' : 'border-t-brand-500' }} p-5">
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Em atraso</p>
                    <p class="mt-2 font-display text-2xl font-bold {{ $counts['overdue'] > 0 ? 'text-status-overdue' : 'text-ink' }}">
                        {{ $counts['overdue'] }}
                    </p>
                    <a href="{{ route('admin.rentals.index', ['overdue' => 1]) }}" class="mt-1 inline-block text-xs font-semibold text-brand-700 hover:underline">
                        Ver atrasos →
                    </a>
                </div>

                <x-stat-card label="Pagamentos pendentes" :value="(string) $counts['pending_payment']" subtitle="Aguardam pagamento" />
                <x-stat-card label="Suporte em aberto" :value="(string) $counts['open_support']" subtitle="Pedidos ativos/pendentes" />
                <x-stat-card label="Receita este mês" :value="$fmtMoney($revenue['this_month'])" subtitle="Mês corrente" />
                <x-stat-card label="Receita 12 meses" :value="$fmtMoney($revenue['last_12_months'])" subtitle="Últimos 12 meses" />
            </div>

            {{-- Charts --}}
            <div class="space-y-6">
                <x-chart
                    id="admin-global-usage-chart"
                    :title="'Utilização ao longo do tempo — ' . ($selectedCategory ? $selectedCategory->name : 'Global (últimos 12 meses)')"
                    :config="$usageChartConfig"
                    height="h-80"
                />

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <x-chart
                        id="admin-global-revenue-chart"
                        :title="'Receita mensal — ' . ($selectedCategory ? $selectedCategory->name : 'Global (últimos 12 meses)')"
                        :config="$revenueChartConfig"
                        height="h-72"
                    />

                    <x-chart
                        id="admin-top-categories-chart"
                        title="Top 5 categorias por dias-equipamento"
                        :config="$topCategoriesChartConfig"
                        height="h-72"
                    />
                </div>
            </div>
        </section>

        {{-- TAB 3: CLIENTS (Instant switchable) --}}
        <section
            id="admin-panel-clients"
            role="tabpanel"
            aria-labelledby="admin-tab-clients"
            data-tab-panel="clients"
            class="{{ $activeTab === 'clients' ? '' : 'hidden' }}"
        >
            <div class="mb-4 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <h2 class="font-display text-xl font-bold text-ink">Clientes</h2>
                    <p class="text-xs text-ink-muted">
                        Pesquise por nome ou e-mail e consulte estatísticas individuais ou force alterações.
                    </p>
                </div>

                <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                    <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-1 gap-2 sm:flex-initial">
                        <input type="hidden" name="tab" value="clients">
                        <label for="dashboard-client-search" class="sr-only">Pesquisar clientes</label>
                        <input
                            id="dashboard-client-search"
                            name="q"
                            type="search"
                            value="{{ $search }}"
                            placeholder="Pesquisar cliente por nome ou e-mail..."
                            class="input w-full sm:w-64"
                        >
                        <button type="submit" class="btn btn-secondary btn-sm">Pesquisar</button>
                    </form>

                    <a href="{{ route('admin.clients.index') }}" class="btn btn-ghost btn-sm">
                        Página completa →
                    </a>
                </div>
            </div>

            @if ($clients->isEmpty())
                <x-empty-state
                    title="Nenhum cliente encontrado"
                    description="Não existem clientes correspondentes à pesquisa indicada."
                />
            @else
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th scope="col" aria-sort="{{ $ariaSort('name') }}" class="px-4 py-3">
                                <a href="{{ route('admin.dashboard', ['tab' => 'clients', 'q' => $search, 'sort' => 'name', 'dir' => $nextDir('name')]) }}" class="hover:text-brand-400">
                                    Cliente{{ $sortMark('name') }}
                                </a>
                            </th>
                            <th scope="col" class="px-4 py-3">Telefone</th>
                            <th scope="col" aria-sort="{{ $ariaSort('rentals') }}" class="px-4 py-3 text-right">
                                <a href="{{ route('admin.dashboard', ['tab' => 'clients', 'q' => $search, 'sort' => 'rentals', 'dir' => $nextDir('rentals')]) }}" class="hover:text-brand-400">
                                    Alugueres{{ $sortMark('rentals') }}
                                </a>
                            </th>
                            <th scope="col" aria-sort="{{ $ariaSort('active') }}" class="px-4 py-3 text-right">
                                <a href="{{ route('admin.dashboard', ['tab' => 'clients', 'q' => $search, 'sort' => 'active', 'dir' => $nextDir('active')]) }}" class="hover:text-brand-400">
                                    Ativos{{ $sortMark('active') }}
                                </a>
                            </th>
                            <th scope="col" aria-sort="{{ $ariaSort('spent') }}" class="px-4 py-3 text-right">
                                <a href="{{ route('admin.dashboard', ['tab' => 'clients', 'q' => $search, 'sort' => 'spent', 'dir' => $nextDir('spent')]) }}" class="hover:text-brand-400">
                                    Total gasto{{ $sortMark('spent') }}
                                </a>
                            </th>
                            <th scope="col" aria-sort="{{ $ariaSort('last_rental') }}" class="px-4 py-3">
                                <a href="{{ route('admin.dashboard', ['tab' => 'clients', 'q' => $search, 'sort' => 'last_rental', 'dir' => $nextDir('last_rental')]) }}" class="hover:text-brand-400">
                                    Último aluguer{{ $sortMark('last_rental') }}
                                </a>
                            </th>
                            <th scope="col" class="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($clients as $row)
                        @php $c = $row['client']; @endphp
                        <tr class="hover:bg-accent-50">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-ink">{{ $c->name }}</p>
                                <p class="text-xs text-ink-muted">{{ $c->email }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-muted">
                                {{ $c->phone }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-ink">
                                {{ $row['rentals_count'] }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-ink">
                                {{ $row['active_count'] }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-ink">
                                <x-price :amount="$row['total_spent']" />
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-muted">
                                {{ $row['last_rental_date']?->format('d/m/Y') ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ route('admin.clients.show', $c) }}" class="btn btn-secondary btn-sm">
                                    Ver
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                @if ($clients->hasPages())
                    <div class="mt-6">
                        {{ $clients->links() }}
                    </div>
                @endif
            @endif
        </section>

        {{-- TAB 4: RENTALS (Instant switchable) --}}
        <section
            id="admin-panel-rentals"
            role="tabpanel"
            aria-labelledby="admin-tab-rentals"
            data-tab-panel="rentals"
            class="{{ $activeTab === 'rentals' ? '' : 'hidden' }}"
        >
            <div class="mb-4 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <h2 class="font-display text-xl font-bold text-ink">Alugueres recentes</h2>
                    <p class="text-xs text-ink-muted">
                        Últimos {{ $recentRentals->count() }} alugueres registados na plataforma.
                    </p>
                </div>

                <a href="{{ route('admin.rentals.index') }}" class="btn btn-ghost btn-sm">
                    Ver lista completa de alugueres →
                </a>
            </div>

            @if ($recentRentals->isEmpty())
                <x-empty-state
                    title="Sem alugueres registados"
                    description="Ainda não existem alugueres para os filtros atuais."
                />
            @else
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th scope="col" class="px-4 py-3">#</th>
                            <th scope="col" class="px-4 py-3">Cliente</th>
                            <th scope="col" class="px-4 py-3">Equipamentos / Categorias</th>
                            <th scope="col" class="px-4 py-3">Período</th>
                            <th scope="col" class="px-4 py-3">Estado</th>
                            <th scope="col" class="px-4 py-3 text-right">Valor</th>
                            <th scope="col" class="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($recentRentals as $rental)
                        @php
                            $cats = $rental->equipment->pluck('category.name')->filter()->unique()->values();
                        @endphp
                        <tr class="hover:bg-accent-50">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold">#{{ $rental->id_record }}</td>
                            <td class="px-4 py-3 text-sm">
                                @if ($rental->client)
                                    <a href="{{ route('admin.clients.show', $rental->client) }}" class="font-semibold text-brand-700 hover:underline">
                                        {{ $rental->client->name }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-muted">
                                {{ $rental->equipment->count() }} un.
                                @if ($cats->isNotEmpty())
                                    · {{ $cats->implode(', ') }}
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-muted">
                                {{ $rental->rental_date?->format('d/m/Y') ?? '—' }} → {{ $rental->max_return_date?->format('d/m/Y') ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1">
                                    <x-badge :status="$rental->order_status" />
                                    @if ($rental->isOverdue())
                                        <x-badge status="overdue" label="Atraso" />
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold">
                                <x-price :amount="$rental->price" />
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ route('admin.rentals.show', $rental) }}" class="btn btn-secondary btn-sm">Ver</a>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </section>

        {{-- TAB 5: ORDERS (Instant switchable + Category filter) --}}
        <section
            id="admin-panel-orders"
            role="tabpanel"
            aria-labelledby="admin-tab-orders"
            data-tab-panel="orders"
            class="{{ $activeTab === 'orders' ? '' : 'hidden' }}"
        >
            <div class="mb-4 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <h2 class="font-display text-xl font-bold text-ink">Pedidos (Suporte &amp; Prolongamentos)</h2>
                    <p class="text-xs text-ink-muted">
                        Filtre os pedidos por categoria de equipamento para separar maquinaria pesada de itens portáteis.
                    </p>
                </div>

                <div class="flex flex-wrap items-end gap-2">
                    <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-end gap-2">
                        <input type="hidden" name="tab" value="orders">
                        @if ($showClaimed)
                            <input type="hidden" name="show_claimed" value="1">
                        @endif
                        <div class="w-full sm:w-auto">
                            <label for="dashboard-order-category" class="form-label">Categoria</label>
                            <select id="dashboard-order-category" name="order_category" class="input mt-1 w-full sm:w-56">
                                <option value="">Todas as categorias</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id_category }}" @selected($orderCategoryId === $cat->id_category)>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
                        @if ($selectedOrderCategory)
                            <a href="{{ route('admin.dashboard', ['tab' => 'orders']) }}" class="btn btn-ghost btn-sm">Limpar</a>
                        @endif
                    </form>

                    <a href="{{ route('admin.orders.index', array_filter(['category' => $orderCategoryId])) }}" class="btn btn-ghost btn-sm">
                        Página completa →
                    </a>
                </div>
            </div>

            @if ($recentOrders->isEmpty())
                <x-empty-state
                    title="Sem pedidos encontrados"
                    description="Não existem pedidos visíveis para a categoria selecionada."
                />
            @else
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th scope="col" class="px-4 py-3">#</th>
                            <th scope="col" class="px-4 py-3">Tipo</th>
                            <th scope="col" class="px-4 py-3">Cliente</th>
                            <th scope="col" class="px-4 py-3">Aluguer / Categorias</th>
                            <th scope="col" class="px-4 py-3">Estado</th>
                            <th scope="col" class="px-4 py-3">Ticket</th>
                            <th scope="col" class="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($recentOrders as $order)
                        @php
                            $cats = $order->rental?->equipment->pluck('category.name')->filter()->unique()->values() ?? collect();
                        @endphp
                        <tr class="hover:bg-accent-50">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold">#{{ $order->id }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs font-semibold">
                                {{ $order->type === 'extension' ? 'Prolongamento' : 'Assistência' }}
                            </td>
                            <td class="px-4 py-3 text-sm">
                                {{ $order->client?->name ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-muted">
                                <span class="font-mono font-semibold text-ink">#{{ $order->id_record }}</span>
                                @if ($cats->isNotEmpty())
                                    · {{ $cats->implode(', ') }}
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <x-badge :status="$order->status" />
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs">
                                @if ($order->status === 'pending')
                                    @if ($order->isClaimedBy($admin))
                                        <span class="font-semibold text-brand-700">Em tratamento por si</span>
                                    @elseif ($order->isClaimedByOther($admin))
                                        <span class="text-ink-muted">{{ $order->claimedBy?->name }}</span>
                                    @else
                                        <span class="text-ink-muted">Lista de espera</span>
                                    @endif
                                @else
                                    <span class="text-ink-muted">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-secondary btn-sm">Gerir</a>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </section>
    </div>

    @can('admin.process-rentals')
        @foreach ($overdueRentals as $rental)
            <x-modal-confirm
                id="resolve-overdue-rental-{{ $rental->id_record }}"
                title="Forçar devolução — Aluguer #{{ $rental->id_record }}"
                message="Confirmar encerramento forçado (devolução) do aluguer #{{ $rental->id_record }}? O equipamento ficará novamente disponível e a ação será registada na auditoria."
                :action="route('admin.tickets.rentals.resolve', $rental)"
                method="POST"
                confirm-label="Forçar devolução"
            />
        @endforeach

        @foreach ($pendingOrders as $order)
            <x-modal-confirm
                id="resolve-pending-order-{{ $order->id }}"
                title="Encerrar pedido #{{ $order->id }}"
                message="Confirmar encerramento forçado do pedido #{{ $order->id }} como concluído?"
                :action="route('admin.tickets.orders.resolve', $order)"
                method="POST"
                confirm-label="Encerrar pedido"
            />
        @endforeach
    @endcan
@endsection
