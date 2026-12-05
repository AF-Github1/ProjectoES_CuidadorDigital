@extends('layouts.app')

@section('title', 'Categorias — Inventário — Administração')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Categorias'],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Inventário</p>
            <h1 class="mt-1 font-display text-3xl font-bold text-ink">Categorias ({{ $categories->total() }})</h1>
        </div>
        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
            <form method="GET" action="{{ route('admin.categories.index') }}" class="flex w-full flex-wrap gap-2 sm:w-auto">
                <input name="q" type="search" value="{{ $q }}" aria-label="Pesquisar categorias" placeholder="Nome da categoria..." class="input w-full sm:w-56">
                <button type="submit" class="btn btn-secondary btn-sm">Pesquisar</button>
                @if (filled($q))
                    <a href="{{ route('admin.categories.index') }}" class="btn btn-ghost btn-sm">Limpar</a>
                @endif
            </form>
            @can('admin.manage-inventory')
                <a href="{{ route('admin.categories.create') }}" class="btn btn-primary btn-sm">+ Nova categoria</a>
            @endcan
        </div>
    </div>

    @if ($categories->isEmpty())
        <x-empty-state title="Sem categorias encontradas" />
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-4 py-3">#</th>
                    <th scope="col" class="px-4 py-3">Nome</th>
                    <th scope="col" class="px-4 py-3">Descrição</th>
                    <th scope="col" class="px-4 py-3 text-right">Equipamentos</th>
                    <th scope="col" class="px-4 py-3 text-right">Ações</th>
                </tr>
            </x-slot:head>
            @foreach ($categories as $category)
                <tr class="hover:bg-accent-50">
                    <td class="px-4 py-3 font-mono text-xs font-bold">#{{ $category->id_category }}</td>
                    <td class="px-4 py-3 font-semibold text-ink">{{ $category->name }}</td>
                    <td class="max-w-md break-words px-4 py-3 text-xs text-ink-muted">{{ $category->description ?? '—' }}</td>
                    <td class="px-4 py-3 text-right font-semibold">{{ $category->equipment_count }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right">
                        <div class="inline-flex items-center gap-2">
                            <a href="{{ route('admin.categories.show', $category) }}" class="btn btn-secondary btn-sm">Ver</a>
                            @can('admin.manage-inventory')
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-ghost btn-sm">Editar</a>
                                <button type="button" data-modal-open="del-cat-{{ $category->id_category }}" class="btn btn-danger btn-sm">Eliminar</button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if ($categories->hasPages())
            <div class="mt-6">{{ $categories->links() }}</div>
        @endif

        @can('admin.manage-inventory')
            @foreach ($categories as $category)
                <x-modal-confirm
                    id="del-cat-{{ $category->id_category }}"
                    title="Eliminar categoria {{ $category->name }}"
                    message="Tem a certeza que pretende eliminar esta categoria?"
                    :action="route('admin.categories.destroy', $category)"
                    method="DELETE"
                    confirm-label="Eliminar"
                />
            @endforeach
        @endcan
    @endif
@endsection
