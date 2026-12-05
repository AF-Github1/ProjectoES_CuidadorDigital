@extends('layouts.app')

@section('title', 'Equipamentos — Inventário — Administração')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Equipamentos'],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Inventário</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                Equipamentos ({{ $equipment->total() }})
            </h1>
        </div>

        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
            <div class="inline-flex border border-stone-300 bg-surface">
                <a
                    href="{{ route('admin.equipment.index', array_filter(['q' => $q])) }}"
                    @if (($show ?? 'active') === 'active') aria-current="page" @endif
                    class="px-3 py-1.5 text-xs font-semibold uppercase tracking-wider {{ ($show ?? 'active') === 'active' ? 'bg-secondary text-white' : 'text-ink hover:bg-stone-100' }}"
                >
                    Ativos
                </a>
                <a
                    href="{{ route('admin.equipment.index', array_filter(['show' => 'discarded', 'q' => $q])) }}"
                    @if (($show ?? 'active') === 'discarded') aria-current="page" @endif
                    class="px-3 py-1.5 text-xs font-semibold uppercase tracking-wider {{ ($show ?? 'active') === 'discarded' ? 'bg-secondary text-white' : 'text-ink hover:bg-stone-100' }}"
                >
                    Descartados ({{ $discardedCount ?? 0 }})
                </a>
            </div>
            <form method="GET" action="{{ route('admin.equipment.index') }}" class="flex w-full flex-wrap gap-2 sm:w-auto">
                @if (($show ?? 'active') === 'discarded')
                    <input type="hidden" name="show" value="discarded">
                @endif
                <input name="q" type="search" value="{{ $q }}" aria-label="Pesquisar equipamentos" placeholder="PIN, modelo ou marca..." class="input w-full sm:w-56">
                <button type="submit" class="btn btn-secondary btn-sm">Pesquisar</button>
                @if (filled($q))
                    <a href="{{ route('admin.equipment.index', ($show ?? 'active') === 'discarded' ? ['show' => 'discarded'] : []) }}" class="btn btn-ghost btn-sm">Limpar</a>
                @endif
            </form>
            @can('admin.manage-inventory')
                <a href="{{ route('admin.equipment.create') }}" class="btn btn-primary btn-sm">+ Novo equipamento</a>
            @endcan
        </div>
    </div>

    @if ($equipment->isEmpty())
        <x-empty-state title="Sem equipamentos encontrados" description="Ajuste a pesquisa ou adicione uma nova unidade." />
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-4 py-3">PIN</th>
                    <th scope="col" class="px-4 py-3">Equipamento</th>
                    <th scope="col" class="px-4 py-3">Categoria</th>
                    <th scope="col" class="px-4 py-3">Armazém</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                    <th scope="col" class="px-4 py-3 text-right">Tarifa/dia</th>
                    <th scope="col" class="px-4 py-3 text-right">Ações</th>
                </tr>
            </x-slot:head>
            @foreach ($equipment as $unit)
                <tr class="hover:bg-accent-50">
                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold">#{{ $unit->pin }}</td>
                    <td class="px-4 py-3 font-semibold text-ink">{{ $unit->name }}</td>
                    <td class="px-4 py-3 text-xs text-ink-muted">{{ $unit->category?->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-xs text-ink-muted">{{ $unit->location?->name ?? '—' }}</td>
                    <td class="whitespace-nowrap px-4 py-3"><x-badge :status="$statuses[$unit->pin] ?? 'available'" /></td>
                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold"><x-price :amount="$unit->daily_price" /></td>
                    <td class="whitespace-nowrap px-4 py-3 text-right">
                        <div class="inline-flex items-center gap-2">
                            <a href="{{ route('admin.equipment.show', $unit) }}" class="btn btn-secondary btn-sm">Ver</a>
                            @if (! $unit->trashed())
                                @can('admin.manage-inventory')
                                    <a href="{{ route('admin.equipment.edit', $unit) }}" class="btn btn-ghost btn-sm">Editar</a>
                                    <button type="button" data-modal-open="del-eq-{{ $unit->pin }}" class="btn btn-danger btn-sm">Descartar</button>
                                @endcan
                            @else
                                @can('admin.manage-inventory')
                                    <button type="button" data-modal-open="restore-eq-{{ $unit->pin }}" class="btn btn-primary btn-sm">Restaurar</button>
                                @endcan
                                @can('admin.purge-equipment')
                                    <button type="button" data-modal-open="purge-eq-{{ $unit->pin }}" class="btn btn-danger btn-sm">Purgar</button>
                                @endcan
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if ($equipment->hasPages())
            <div class="mt-6">{{ $equipment->links() }}</div>
        @endif

        @can('admin.manage-inventory')
            @foreach ($equipment as $unit)
                @if (! $unit->trashed())
                    <x-modal-confirm
                        id="del-eq-{{ $unit->pin }}"
                        title="Descartar equipamento PIN #{{ $unit->pin }}"
                        message="Tem a certeza que pretende descartar {{ $unit->name }}? A unidade deixará de estar disponível no catálogo, mas todo o histórico de alugueres e manutenção será preservado."
                        :action="route('admin.equipment.destroy', $unit)"
                        method="DELETE"
                        confirm-label="Descartar"
                    />
                @else
                    <x-modal-confirm
                        id="restore-eq-{{ $unit->pin }}"
                        title="Restaurar equipamento PIN #{{ $unit->pin }}"
                        message="Pretende restaurar {{ $unit->name }}? A unidade voltará a ficar ativa e disponível para aluguer no catálogo."
                        :action="route('admin.equipment.restore', $unit)"
                        method="POST"
                        confirm-label="Restaurar"
                        confirm-variant="primary"
                    />
                @endif
            @endforeach
        @endcan

        @can('admin.purge-equipment')
            @foreach ($equipment as $unit)
                @if ($unit->trashed())
                    <x-modal-confirm
                        id="purge-eq-{{ $unit->pin }}"
                        title="Purgar permanentemente PIN #{{ $unit->pin }}"
                        message="ATENÇÃO: Esta ação remove definitivamente {{ $unit->name }} e elimina todas as suas associações históricas de alugueres e registos de estado. Não pode ser desfeita."
                        :action="route('admin.equipment.purge', $unit)"
                        method="DELETE"
                        confirm-label="Purgar permanentemente"
                    />
                @endif
            @endforeach
        @endcan
    @endif
@endsection
