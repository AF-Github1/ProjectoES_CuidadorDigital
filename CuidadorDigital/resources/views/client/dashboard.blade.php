@extends('layouts.app')

@section('title', 'Painel do cliente — Alugueres Construção Civil Lda.')

@section('content')
    @php
        $fmtMoney = fn (float $v): string => number_format($v, 2, ',', '.') . ' €';
    @endphp

    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Painel do cliente'],
    ]" />

    {{-- Greeting + Quick Links --}}
    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 lg:flex-row lg:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Área de cliente</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                Olá, {{ $client->name }}
            </h1>
            <p class="mt-1 text-sm text-ink-muted">
                Acompanhe os seus alugueres, utilização de maquinaria e média de custos.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('catalog.index') }}" class="btn btn-primary btn-sm">
                Catálogo
            </a>
            <a href="{{ route('client.rentals.index') }}" class="btn btn-secondary btn-sm">
                Os meus alugueres
            </a>
            <a href="{{ route('client.worksites.index') }}" class="btn btn-ghost btn-sm">
                As minhas obras
            </a>
            <a href="{{ route('client.profile.edit') }}" class="btn btn-ghost btn-sm">
                Perfil
            </a>
        </div>
    </div>

    {{-- Status Cards Row --}}
    <section aria-label="Resumo de estado" class="mb-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <x-stat-card
            label="Alugueres ativos"
            :value="(string) $counts['active']"
            subtitle="Em curso"
        />

        <x-stat-card
            label="Próximas reservas"
            :value="(string) $counts['reserved']"
            subtitle="Confirmadas"
        />

        <div class="card border-t-4 border-t-brand-500 p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Pagamento pendente</p>
            <p class="mt-2 font-display text-2xl font-bold text-ink">{{ $counts['pending_payment'] }}</p>
            @if ($counts['first_pending_id'])
                <a
                    href="{{ route('payment.create', $counts['first_pending_id']) }}"
                    class="mt-1 inline-block text-xs font-bold uppercase tracking-wider text-brand-700 hover:underline"
                >
                    Pagar →
                </a>
            @else
                <p class="mt-1 text-xs text-ink-muted">Sem pendências</p>
            @endif
        </div>

        <x-stat-card
            label="Pedidos de suporte"
            :value="(string) $counts['open_support']"
            subtitle="Em aberto"
        />

        <div class="card col-span-2 border-t-4 {{ $counts['overdue'] > 0 ? 'border-t-status-overdue' : 'border-t-brand-500' }} p-5 sm:col-span-1">
            <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Em atraso</p>
            <p class="mt-2 font-display text-2xl font-bold {{ $counts['overdue'] > 0 ? 'text-status-overdue' : 'text-ink' }}">
                {{ $counts['overdue'] }}
            </p>
            <p class="mt-1 text-xs text-ink-muted">
                {{ $counts['overdue'] > 0 ? 'Devolução expirada' : 'Tudo em dia' }}
            </p>
        </div>
    </section>

    {{-- Full-width Usage Over Time Line Chart --}}
    <section aria-label="Utilização ao longo do tempo" class="mb-8">
        <x-chart
            id="client-usage-chart"
            title="Utilização ao longo do tempo (últimos 12 meses)"
            :config="$usageChartConfig"
            height="h-80"
        />
    </section>

    {{-- Average Spend Cards + Monthly Spend Chart --}}
    <section aria-label="Despesa média e mensal" class="mb-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-1">
            <x-stat-card
                label="Média semanal"
                :value="$fmtMoney($averages['week'])"
                subtitle="Com base no histórico pago"
            />
            <x-stat-card
                label="Média mensal"
                :value="$fmtMoney($averages['month'])"
                subtitle="Média por mês de atividade"
            />
            <x-stat-card
                label="Média anual"
                :value="$fmtMoney($averages['year'])"
                :subtitle="'Total acumulado: ' . $fmtMoney($averages['total'])"
            />
        </div>

        <div class="lg:col-span-2">
            <x-chart
                id="client-spend-chart"
                title="Despesa mensal (últimos 12 meses)"
                :config="$spendChartConfig"
                height="h-80"
                class="h-full"
            />
        </div>
    </section>

    {{-- Rented Equipment List --}}
    <section aria-label="Equipamentos alugados">
        <div class="mb-4 flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <h2 class="font-display text-xl font-bold text-ink">Equipamentos alugados</h2>
                <p class="text-xs text-ink-muted">
                    Unidades associadas aos seus contratos de aluguer (mais recentes primeiro).
                </p>
            </div>

            <div class="inline-flex gap-2">
                <a
                    href="{{ route('client.dashboard', ['filter' => 'all']) }}"
                    @if ($filter === 'all') aria-current="page" @endif
                    class="border px-3 py-1.5 text-xs font-semibold uppercase tracking-wider {{ $filter === 'all' ? 'border-secondary bg-secondary text-white' : 'border-stone-300 bg-surface text-ink hover:border-brand-500' }}"
                >
                    Todos
                </a>
                <a
                    href="{{ route('client.dashboard', ['filter' => 'current']) }}"
                    @if ($filter === 'current') aria-current="page" @endif
                    class="border px-3 py-1.5 text-xs font-semibold uppercase tracking-wider {{ $filter === 'current' ? 'border-secondary bg-secondary text-white' : 'border-stone-300 bg-surface text-ink hover:border-brand-500' }}"
                >
                    Atuais
                </a>
            </div>
        </div>

        @if ($rentedEquipment->isEmpty())
            <x-empty-state
                title="Ainda não tem alugueres"
                description="Quando reservar equipamentos, verá aqui a lista completa das suas unidades alugadas, datas e custos."
            >
                <x-slot:action>
                    <a href="{{ route('catalog.index') }}" class="btn btn-primary">
                        Explorar catálogo
                    </a>
                </x-slot:action>
            </x-empty-state>
        @else
            {{-- Desktop Table --}}
            <div class="hidden md:block">
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th scope="col" class="px-4 py-3">Equipamento</th>
                            <th scope="col" class="px-4 py-3">PIN</th>
                            <th scope="col" class="px-4 py-3">Aluguer</th>
                            <th scope="col" class="px-4 py-3">Datas</th>
                            <th scope="col" class="px-4 py-3">Devolução</th>
                            <th scope="col" class="px-4 py-3">Destino</th>
                            <th scope="col" class="px-4 py-3">Estado</th>
                            <th scope="col" class="px-4 py-3 text-right">Valor linha</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($rentedEquipment as $row)
                        @php
                            $unit = $row['equipment'];
                            $rental = $row['rental'];
                        @endphp
                        <tr class="hover:bg-accent-50">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-ink">{{ $unit->name }}</p>
                                <p class="text-xs text-ink-muted">{{ $unit->category?->name ?? '—' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-ink">
                                #{{ $unit->pin }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <a
                                    href="{{ route('client.rentals.show', $rental) }}"
                                    class="font-mono text-xs font-bold text-brand-700 hover:underline"
                                >
                                    #{{ $rental->id_record }}
                                </a>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-muted">
                                {{ $rental->rental_date?->format('d/m/Y') }} → {{ $rental->max_return_date?->format('d/m/Y') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-muted">
                                {{ $rental->return_date?->format('d/m/Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-muted">
                                {{ $row['destination_label'] }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1">
                                    <x-badge :status="$rental->order_status" />
                                    @if ($row['is_overdue'])
                                        <x-badge status="overdue" label="Em atraso" />
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-ink">
                                <x-price :amount="$row['line_price']" />
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            </div>

            {{-- Mobile Cards --}}
            <div class="space-y-3 md:hidden">
                @foreach ($rentedEquipment as $row)
                    @php
                        $unit = $row['equipment'];
                        $rental = $row['rental'];
                    @endphp
                    <article class="card p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">
                                    {{ $unit->category?->name ?? 'Equipamento' }}
                                </p>
                                <h3 class="font-display text-base font-bold text-ink">{{ $unit->name }}</h3>
                                <p class="font-mono text-xs text-ink-muted">PIN #{{ $unit->pin }}</p>
                            </div>
                            <div class="flex flex-col items-end gap-1">
                                <x-badge :status="$rental->order_status" />
                                @if ($row['is_overdue'])
                                    <x-badge status="overdue" label="Em atraso" />
                                @endif
                            </div>
                        </div>

                        <dl class="mt-3 grid grid-cols-2 gap-2 border-t border-stone-200 pt-3 text-xs">
                            <div>
                                <dt class="text-ink-muted">Período</dt>
                                <dd class="font-medium text-ink">
                                    {{ $rental->rental_date?->format('d/m/Y') }} → {{ $rental->max_return_date?->format('d/m/Y') }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-ink-muted">Devolução</dt>
                                <dd class="font-medium text-ink">{{ $rental->return_date?->format('d/m/Y') ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-ink-muted">Destino</dt>
                                <dd class="font-medium text-ink">{{ $row['destination_label'] }}</dd>
                            </div>
                            <div class="text-right">
                                <dt class="text-ink-muted">Valor linha</dt>
                                <dd class="font-bold text-ink"><x-price :amount="$row['line_price']" /></dd>
                            </div>
                        </dl>

                        <div class="mt-3 border-t border-stone-200 pt-3 text-right">
                            <a
                                href="{{ route('client.rentals.show', $rental) }}"
                                class="text-xs font-bold uppercase tracking-wider text-brand-700 hover:underline"
                            >
                                Ver aluguer #{{ $rental->id_record }} →
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($rentedEquipment->hasPages())
                <div class="mt-6">
                    {{ $rentedEquipment->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
