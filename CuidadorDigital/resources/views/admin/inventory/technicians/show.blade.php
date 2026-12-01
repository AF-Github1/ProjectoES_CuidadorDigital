@extends('layouts.app')
@section('title', $technician->name . ' — Técnicos')
@section('content')
    <x-breadcrumbs :items="[['label' => 'Administração', 'href' => route('admin.dashboard')], ['label' => 'Técnicos', 'href' => route('admin.technicians.index')], ['label' => $technician->name]]" />
    <div class="mb-6 flex items-center justify-between border-b border-stone-200 pb-4">
        <div>
            <h1 class="font-display text-3xl font-bold text-ink">{{ $technician->name }}</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ $technician->phone }} · {{ $technician->baseLocation?->address ?? 'Sem base definida' }}</p>
        </div>
        @can('admin.manage-inventory')
            <a href="{{ route('admin.technicians.edit', $technician) }}" class="btn btn-primary btn-sm">Editar</a>
        @endcan
    </div>

    <h2 class="mb-3 font-display text-xl font-bold text-ink">Pedidos atribuídos ({{ $technician->orders->count() }})</h2>
    @if ($technician->orders->isEmpty())
        <div class="card p-5 text-sm text-ink-muted">Sem pedidos atribuídos a este técnico.</div>
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">Cliente</th>
                    <th class="px-4 py-3">Aluguer</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Ações</th>
                </tr>
            </x-slot:head>
            @foreach ($technician->orders as $order)
                <tr class="hover:bg-accent-50">
                    <td class="px-4 py-3 font-mono text-xs font-bold">#{{ $order->id }}</td>
                    <td class="px-4 py-3 text-sm">{{ $order->client?->name ?? '—' }}</td>
                    <td class="px-4 py-3 font-mono text-xs">#{{ $order->id_record }}</td>
                    <td class="px-4 py-3"><x-badge :status="$order->status" /></td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-secondary btn-sm">Ver</a>
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
@endsection
