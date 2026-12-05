@extends('layouts.app')

@section('title', 'Especificações — Inventário — Administração')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Especificações'],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Inventário</p>
            <h1 class="mt-1 font-display text-3xl font-bold text-ink">Especificações ({{ $specifications->total() }})</h1>
        </div>
        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
            <form method="GET" action="{{ route('admin.specifications.index') }}" class="flex w-full flex-wrap gap-2 sm:w-auto">
                <input name="q" type="search" value="{{ $q }}" aria-label="Pesquisar especificações" placeholder="Código, modelo ou marca..." class="input w-full sm:w-56">
                <button type="submit" class="btn btn-secondary btn-sm">Pesquisar</button>
                @if (filled($q))
                    <a href="{{ route('admin.specifications.index') }}" class="btn btn-ghost btn-sm">Limpar</a>
                @endif
            </form>
            @can('admin.manage-inventory')
                <a href="{{ route('admin.specifications.create') }}" class="btn btn-primary btn-sm">+ Nova especificação</a>
            @endcan
        </div>
    </div>

    @if ($specifications->isEmpty())
        <x-empty-state title="Sem especificações encontradas" />
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-4 py-3">Código</th>
                    <th scope="col" class="px-4 py-3">Modelo / Marca</th>
                    <th scope="col" class="px-4 py-3">Consumo</th>
                    <th scope="col" class="px-4 py-3 text-right">Unidades</th>
                    <th scope="col" class="px-4 py-3 text-right">Tarifa/dia</th>
                    <th scope="col" class="px-4 py-3 text-right">Ações</th>
                </tr>
            </x-slot:head>
            @foreach ($specifications as $spec)
                <tr class="hover:bg-accent-50">
                    <td class="px-4 py-3 font-mono text-xs font-bold">#{{ $spec->cat_code }}</td>
                    <td class="px-4 py-3 font-semibold text-ink">{{ $spec->name }} <span class="font-normal text-ink-muted">· {{ $spec->brand }}</span></td>
                    <td class="px-4 py-3 text-xs text-ink-muted">{{ $spec->consumption_type }}</td>
                    <td class="px-4 py-3 text-right font-semibold">{{ $spec->equipment_count }}</td>
                    <td class="px-4 py-3 text-right font-semibold"><x-price :amount="$spec->time_price" /></td>
                    <td class="whitespace-nowrap px-4 py-3 text-right">
                        <div class="inline-flex items-center gap-2">
                            <a href="{{ route('admin.specifications.show', $spec) }}" class="btn btn-secondary btn-sm">Ver</a>
                            @can('admin.manage-inventory')
                                <a href="{{ route('admin.specifications.edit', $spec) }}" class="btn btn-ghost btn-sm">Editar</a>
                                <button type="button" data-modal-open="del-spec-{{ $spec->cat_code }}" class="btn btn-danger btn-sm">Eliminar</button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if ($specifications->hasPages())
            <div class="mt-6">{{ $specifications->links() }}</div>
        @endif

        @can('admin.manage-inventory')
            @foreach ($specifications as $spec)
                <x-modal-confirm
                    id="del-spec-{{ $spec->cat_code }}"
                    title="Eliminar especificação #{{ $spec->cat_code }}"
                    message="Tem a certeza que pretende eliminar {{ $spec->name }} ({{ $spec->brand }})?"
                    :action="route('admin.specifications.destroy', $spec)"
                    method="DELETE"
                    confirm-label="Eliminar"
                />
            @endforeach
        @endcan
    @endif
@endsection
