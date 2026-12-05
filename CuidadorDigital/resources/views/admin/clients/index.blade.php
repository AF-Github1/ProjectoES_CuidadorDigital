@extends('layouts.app')

@section('title', 'Clientes — Administração — Alugueres Construção Civil Lda.')

@section('content')
    @php
        $nextDir = fn (string $col): string => ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
        $sortMark = fn (string $col): string => $sort === $col ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
        $ariaSort = fn (string $col): string => $sort === $col ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none';
    @endphp

    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Clientes'],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Gestão de clientes</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                Lista de clientes ({{ $clients->total() }})
            </h1>
        </div>

        <form method="GET" action="{{ route('admin.clients.index') }}" class="flex w-full gap-2 sm:w-auto">
            <label for="clients-search" class="sr-only">Pesquisar cliente</label>
            <input
                id="clients-search"
                name="q"
                type="search"
                value="{{ $search }}"
                placeholder="Nome, e-mail ou telefone..."
                class="input w-full sm:w-72"
            >
            <button type="submit" class="btn btn-primary btn-sm">Pesquisar</button>
            @if (filled($search))
                <a href="{{ route('admin.clients.index') }}" class="btn btn-ghost btn-sm">Limpar</a>
            @endif
        </form>
    </div>

    @if ($clients->isEmpty())
        <x-empty-state
            title="Nenhum cliente encontrado"
            description="Ajuste o termo de pesquisa para encontrar o cliente pretendido."
        />
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th scope="col" aria-sort="{{ $ariaSort('name') }}" class="px-4 py-3">
                        <a href="{{ route('admin.clients.index', ['q' => $search, 'sort' => 'name', 'dir' => $nextDir('name')]) }}" class="hover:text-brand-400">
                            Cliente{{ $sortMark('name') }}
                        </a>
                    </th>
                    <th scope="col" class="px-4 py-3">Telefone</th>
                    <th scope="col" aria-sort="{{ $ariaSort('rentals') }}" class="px-4 py-3 text-right">
                        <a href="{{ route('admin.clients.index', ['q' => $search, 'sort' => 'rentals', 'dir' => $nextDir('rentals')]) }}" class="hover:text-brand-400">
                            Alugueres{{ $sortMark('rentals') }}
                        </a>
                    </th>
                    <th scope="col" aria-sort="{{ $ariaSort('active') }}" class="px-4 py-3 text-right">
                        <a href="{{ route('admin.clients.index', ['q' => $search, 'sort' => 'active', 'dir' => $nextDir('active')]) }}" class="hover:text-brand-400">
                            Ativos{{ $sortMark('active') }}
                        </a>
                    </th>
                    <th scope="col" aria-sort="{{ $ariaSort('spent') }}" class="px-4 py-3 text-right">
                        <a href="{{ route('admin.clients.index', ['q' => $search, 'sort' => 'spent', 'dir' => $nextDir('spent')]) }}" class="hover:text-brand-400">
                            Total gasto{{ $sortMark('spent') }}
                        </a>
                    </th>
                    <th scope="col" aria-sort="{{ $ariaSort('last_rental') }}" class="px-4 py-3">
                        <a href="{{ route('admin.clients.index', ['q' => $search, 'sort' => 'last_rental', 'dir' => $nextDir('last_rental')]) }}" class="hover:text-brand-400">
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
                    <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-muted">{{ $c->phone }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-ink">{{ $row['rentals_count'] }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-ink">{{ $row['active_count'] }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-ink">
                        <x-price :amount="$row['total_spent']" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-muted">
                        {{ $row['last_rental_date']?->format('d/m/Y') ?? '—' }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right">
                        <div class="inline-flex items-center gap-2">
                            <a href="{{ route('admin.clients.show', $c) }}" class="btn btn-secondary btn-sm">Ver</a>
                            @can('admin.force-edit-clients')
                                <a href="{{ route('admin.clients.edit', $c) }}" class="btn btn-ghost btn-sm">Editar</a>
                            @endcan
                        </div>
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
@endsection
