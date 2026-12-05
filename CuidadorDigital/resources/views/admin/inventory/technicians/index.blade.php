@extends('layouts.app')

@section('title', 'Técnicos — Inventário — Administração')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Técnicos'],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Inventário</p>
            <h1 class="mt-1 font-display text-3xl font-bold text-ink">Técnicos ({{ $technicians->total() }})</h1>
        </div>
        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
            <form method="GET" action="{{ route('admin.technicians.index') }}" class="flex w-full flex-wrap gap-2 sm:w-auto">
                <input name="q" type="search" value="{{ $q }}" aria-label="Pesquisar técnicos" placeholder="Nome ou telefone..." class="input w-full sm:w-56">
                <button type="submit" class="btn btn-secondary btn-sm">Pesquisar</button>
                @if (filled($q))
                    <a href="{{ route('admin.technicians.index') }}" class="btn btn-ghost btn-sm">Limpar</a>
                @endif
            </form>
            @can('admin.manage-inventory')
                <a href="{{ route('admin.technicians.create') }}" class="btn btn-primary btn-sm">+ Novo técnico</a>
            @endcan
        </div>
    </div>

    @if ($technicians->isEmpty())
        <x-empty-state title="Sem técnicos encontrados" />
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-4 py-3">Nome</th>
                    <th scope="col" class="px-4 py-3">Telefone</th>
                    <th scope="col" class="px-4 py-3">Base</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                    <th scope="col" class="px-4 py-3 text-right">Pedidos</th>
                    <th scope="col" class="px-4 py-3 text-right">Ações</th>
                </tr>
            </x-slot:head>
            @foreach ($technicians as $tech)
                <tr class="hover:bg-accent-50">
                    <td class="px-4 py-3 font-semibold text-ink">{{ $tech->name }}</td>
                    <td class="px-4 py-3 text-xs text-ink-muted">{{ $tech->phone }}</td>
                    <td class="px-4 py-3 text-xs text-ink-muted">{{ $tech->baseLocation?->address ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <x-badge :status="$tech->status === 1 ? 'available' : 'unavailable'" :label="$tech->status === 1 ? 'Disponível' : 'Indisponível'" />
                    </td>
                    <td class="px-4 py-3 text-right font-semibold">{{ $tech->orders_count }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right">
                        <div class="inline-flex items-center gap-2">
                            <a href="{{ route('admin.technicians.show', $tech) }}" class="btn btn-secondary btn-sm">Ver</a>
                            @can('admin.manage-inventory')
                                <a href="{{ route('admin.technicians.edit', $tech) }}" class="btn btn-ghost btn-sm">Editar</a>
                                <button type="button" data-modal-open="del-tech-{{ $tech->id_technician }}" class="btn btn-danger btn-sm">Eliminar</button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if ($technicians->hasPages())
            <div class="mt-6">{{ $technicians->links() }}</div>
        @endif

        @can('admin.manage-inventory')
            @foreach ($technicians as $tech)
                <x-modal-confirm
                    id="del-tech-{{ $tech->id_technician }}"
                    title="Eliminar técnico {{ $tech->name }}"
                    message="Tem a certeza que pretende eliminar este técnico e a sua base?"
                    :action="route('admin.technicians.destroy', $tech)"
                    method="DELETE"
                    confirm-label="Eliminar"
                />
            @endforeach
        @endcan
    @endif
@endsection
