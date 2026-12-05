@extends('layouts.app')

@section('title', $client->name . ' — Clientes — Administração')

@section('content')
    @php
        $fmtMoney = fn (float $v): string => number_format($v, 2, ',', '.') . ' €';
    @endphp

    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Clientes', 'href' => route('admin.clients.index')],
        ['label' => $client->name],
    ]" />

    {{-- Header + Force Edit CTA --}}
    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Ficha de cliente #{{ $client->id_user }}</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                {{ $client->name }}
            </h1>
            <p class="mt-1 break-words text-sm text-ink-muted">
                {{ $client->email }} · {{ $client->phone }}
                @if ($client->address)
                    · {{ $client->address }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @can('admin.force-edit-clients')
                <a href="{{ route('admin.clients.edit', $client) }}" class="btn btn-primary">
                    Editar dados do cliente
                </a>
            @endcan
            <a href="{{ route('admin.clients.index') }}" class="btn btn-ghost">
                ← Lista de clientes
            </a>
        </div>
    </div>

    {{-- Status Cards --}}
    <section aria-label="Estados do cliente" class="mb-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <x-stat-card label="Ativos" :value="(string) $counts['active']" />
        <x-stat-card label="Reservados" :value="(string) $counts['reserved']" />
        <x-stat-card label="Pendentes pag." :value="(string) $counts['pending_payment']" />
        <x-stat-card label="Suporte aberto" :value="(string) $counts['open_support']" />
        <x-stat-card label="Em atraso" :value="(string) $counts['overdue']" class="col-span-2 sm:col-span-1" />
    </section>

    {{-- Client Usage & Spend Charts + Averages --}}
    <section class="mb-8 space-y-6">
        <x-chart
            id="admin-client-usage-chart"
            title="Utilização do cliente (últimos 12 meses)"
            :config="$usageChartConfig"
            height="h-72"
        />

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-1">
                <x-stat-card label="Média semanal" :value="$fmtMoney($averages['week'])" />
                <x-stat-card label="Média mensal" :value="$fmtMoney($averages['month'])" />
                <x-stat-card
                    label="Média anual"
                    :value="$fmtMoney($averages['year'])"
                    :subtitle="'Total pago: ' . $fmtMoney($averages['total'])"
                />
            </div>

            <div class="lg:col-span-2">
                <x-chart
                    id="admin-client-spend-chart"
                    title="Despesa mensal do cliente (últimos 12 meses)"
                    :config="$spendChartConfig"
                    height="h-72"
                    class="h-full"
                />
            </div>
        </div>
    </section>

    {{-- Rented Equipment List --}}
    <section class="mb-8">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-xl font-bold text-ink">Equipamentos alugados</h2>
            <div class="inline-flex gap-2">
                <a
                    href="{{ route('admin.clients.show', ['client' => $client, 'filter' => 'all']) }}"
                    @if ($filter === 'all') aria-current="page" @endif
                    class="border px-3 py-1 text-xs font-semibold uppercase {{ $filter === 'all' ? 'border-secondary bg-secondary text-white' : 'border-stone-300 bg-surface text-ink' }}"
                >
                    Todos
                </a>
                <a
                    href="{{ route('admin.clients.show', ['client' => $client, 'filter' => 'current']) }}"
                    @if ($filter === 'current') aria-current="page" @endif
                    class="border px-3 py-1 text-xs font-semibold uppercase {{ $filter === 'current' ? 'border-secondary bg-secondary text-white' : 'border-stone-300 bg-surface text-ink' }}"
                >
                    Atuais
                </a>
            </div>
        </div>

        @if ($rentedEquipment->isEmpty())
            <div class="card p-5 text-sm text-ink-muted">Este cliente ainda não alugou equipamentos.</div>
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-4 py-3">Equipamento</th>
                        <th scope="col" class="px-4 py-3">PIN</th>
                        <th scope="col" class="px-4 py-3">Aluguer</th>
                        <th scope="col" class="px-4 py-3">Datas</th>
                        <th scope="col" class="px-4 py-3">Estado</th>
                        <th scope="col" class="px-4 py-3 text-right">Valor linha</th>
                    </tr>
                </x-slot:head>

                @foreach ($rentedEquipment as $row)
                    <tr class="hover:bg-accent-50">
                        <td class="px-4 py-3 font-medium text-ink">{{ $row['equipment']->name }}</td>
                        <td class="px-4 py-3 font-mono text-xs">#{{ $row['equipment']->pin }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.rentals.show', $row['rental']) }}" class="font-mono text-xs font-bold text-brand-700 hover:underline">
                                #{{ $row['rental']->id_record }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-xs text-ink-muted">
                            {{ $row['rental']->rental_date?->format('d/m/Y') }} → {{ $row['rental']->max_return_date?->format('d/m/Y') }}
                        </td>
                        <td class="px-4 py-3"><x-badge :status="$row['rental']->order_status" /></td>
                        <td class="px-4 py-3 text-right font-semibold"><x-price :amount="$row['line_price']" /></td>
                    </tr>
                @endforeach
            </x-table>

            @if ($rentedEquipment->hasPages())
                <div class="mt-4">{{ $rentedEquipment->links() }}</div>
            @endif
        @endif
    </section>

    {{-- Rentals & Orders Tables --}}
    <div class="grid grid-cols-1 gap-8 xl:grid-cols-2">
        <section>
            <h2 class="mb-3 font-display text-xl font-bold text-ink">Alugueres ({{ $rentals->count() }})</h2>
            @if ($rentals->isEmpty())
                <div class="card p-5 text-sm text-ink-muted">Sem alugueres registados.</div>
            @else
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th scope="col" class="px-4 py-3">#</th>
                            <th scope="col" class="px-4 py-3">Período</th>
                            <th scope="col" class="px-4 py-3">Estado</th>
                            <th scope="col" class="px-4 py-3 text-right">Valor</th>
                            <th scope="col" class="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </x-slot:head>
                    @foreach ($rentals as $rental)
                        <tr class="hover:bg-accent-50">
                            <td class="px-4 py-3 font-mono text-xs font-bold">#{{ $rental->id_record }}</td>
                            <td class="px-4 py-3 text-xs text-ink-muted">
                                {{ $rental->rental_date?->format('d/m/Y') }} → {{ $rental->max_return_date?->format('d/m/Y') }}
                            </td>
                            <td class="px-4 py-3"><x-badge :status="$rental->order_status" /></td>
                            <td class="px-4 py-3 text-right font-semibold"><x-price :amount="$rental->price ?? 0" /></td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.rentals.show', $rental) }}" class="btn btn-secondary btn-sm">Ver</a>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </section>

        <section>
            <h2 class="mb-3 font-display text-xl font-bold text-ink">Pedidos ({{ $orders->count() }})</h2>
            @if ($orders->isEmpty())
                <div class="card p-5 text-sm text-ink-muted">Sem pedidos registados.</div>
            @else
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th scope="col" class="px-4 py-3">#</th>
                            <th scope="col" class="px-4 py-3">Tipo</th>
                            <th scope="col" class="px-4 py-3">Estado</th>
                            <th scope="col" class="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </x-slot:head>
                    @foreach ($orders as $order)
                        <tr class="hover:bg-accent-50">
                            <td class="px-4 py-3 font-mono text-xs font-bold">#{{ $order->id }}</td>
                            <td class="px-4 py-3 text-xs">{{ $order->type === 'extension' ? 'Prolongamento' : 'Assistência' }}</td>
                            <td class="px-4 py-3"><x-badge :status="$order->status" /></td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-secondary btn-sm">Ver</a>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </section>
    </div>
@endsection
