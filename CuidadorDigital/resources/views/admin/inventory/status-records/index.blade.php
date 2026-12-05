@extends('layouts.app')

@section('title', 'Indisponibilidades — Inventário — Administração')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Indisponibilidades'],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Inventário</p>
            <h1 class="mt-1 font-display text-3xl font-bold text-ink">Indisponibilidades ({{ $records->total() }})</h1>
        </div>
        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
            <form method="GET" action="{{ route('admin.status-records.index') }}" class="flex w-full flex-wrap gap-2 sm:w-auto">
                <input name="q" type="search" value="{{ $q }}" aria-label="Pesquisar indisponibilidades" placeholder="PIN, estado ou motivo..." class="input w-full sm:w-56">
                <button type="submit" class="btn btn-secondary btn-sm">Pesquisar</button>
                @if (filled($q))
                    <a href="{{ route('admin.status-records.index') }}" class="btn btn-ghost btn-sm">Limpar</a>
                @endif
            </form>
            @can('admin.manage-inventory')
                <a href="{{ route('admin.status-records.create') }}" class="btn btn-primary btn-sm">+ Nova indisponibilidade</a>
            @endcan
        </div>
    </div>

    @if ($records->isEmpty())
        <x-empty-state title="Sem registos de indisponibilidade" />
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-4 py-3">Equipamento</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                    <th scope="col" class="px-4 py-3">Início</th>
                    <th scope="col" class="px-4 py-3">Fim</th>
                    <th scope="col" class="px-4 py-3">Motivo</th>
                    <th scope="col" class="px-4 py-3 text-right">Ações</th>
                </tr>
            </x-slot:head>
            @foreach ($records as $record)
                <tr class="hover:bg-accent-50">
                    <td class="px-4 py-3">
                        <p class="font-semibold text-ink">{{ $record->equipment?->name ?? 'Equipamento' }}</p>
                        <p class="font-mono text-xs text-ink-muted">PIN #{{ $record->pin }}</p>
                    </td>
                    <td class="px-4 py-3"><x-badge status="maintenance" :label="\App\Models\StatusRecord::STATUSES[$record->status] ?? ucfirst($record->status)" /></td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs">{{ $record->start_date?->format('d/m/Y H:i') }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-muted">{{ $record->end_date?->format('d/m/Y H:i') ?? 'Em curso' }}</td>
                    <td class="max-w-md break-words px-4 py-3 text-xs text-ink-muted">{{ $record->reason ?? '—' }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right">
                        <div class="inline-flex items-center gap-2">
                            <a href="{{ route('admin.status-records.show', $record) }}" class="btn btn-secondary btn-sm">Ver</a>
                            @can('admin.manage-inventory')
                                <a href="{{ route('admin.status-records.edit', $record) }}" class="btn btn-ghost btn-sm">Editar</a>
                                <button type="button" data-modal-open="del-sr-{{ $record->id_status_record }}" class="btn btn-danger btn-sm">Eliminar</button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if ($records->hasPages())
            <div class="mt-6">{{ $records->links() }}</div>
        @endif

        @can('admin.manage-inventory')
            @foreach ($records as $record)
                <x-modal-confirm
                    id="del-sr-{{ $record->id_status_record }}"
                    title="Eliminar indisponibilidade #{{ $record->id_status_record }}"
                    message="Tem a certeza que pretende remover este registo de indisponibilidade?"
                    :action="route('admin.status-records.destroy', $record)"
                    method="DELETE"
                    confirm-label="Eliminar"
                />
            @endforeach
        @endcan
    @endif
@endsection
