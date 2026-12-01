@extends('layouts.app')

@section('title', 'Alugueres — Administração — Alugueres Construção Civil Lda.')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Alugueres'],
    ]" />

    <div class="mb-6 border-b border-stone-200 pb-5">
        <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Operações</p>
        <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
            Gestão de alugueres ({{ $rentals->total() }})
        </h1>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.rentals.index') }}" class="card mb-6 grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 lg:grid-cols-6">
        <div>
            <label for="filter-status" class="form-label">Estado</label>
            <select id="filter-status" name="status" class="input mt-1.5">
                <option value="">Todos</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>
                        {{ $st->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="filter-client" class="form-label">Cliente</label>
            <select id="filter-client" name="client" class="input mt-1.5">
                <option value="">Todos</option>
                @foreach ($clients as $c)
                    <option value="{{ $c->id_user }}" @selected((string) $filters['client'] === (string) $c->id_user)>
                        {{ $c->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="filter-from" class="form-label">De</label>
            <input id="filter-from" name="from" type="date" value="{{ $filters['from'] }}" class="input mt-1.5">
        </div>

        <div>
            <label for="filter-until" class="form-label">Até</label>
            <input id="filter-until" name="until" type="date" value="{{ $filters['until'] }}" class="input mt-1.5">
        </div>

        <div>
            <label for="filter-pin" class="form-label">PIN</label>
            <input id="filter-pin" name="pin" type="text" value="{{ $filters['pin'] }}" placeholder="Ex.: 1001" class="input mt-1.5">
        </div>

        <div class="flex flex-col justify-between gap-2">
            <label class="mt-5 flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
                <input type="checkbox" name="overdue" value="1" @checked($filters['overdue']) class="h-4 w-4 border-stone-400 text-brand-500">
                <span>Apenas em atraso</span>
            </label>

            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-1">Filtrar</button>
                <a href="{{ route('admin.rentals.index') }}" class="btn btn-ghost btn-sm">Limpar</a>
            </div>
        </div>
    </form>

    @if ($rentals->isEmpty())
        <x-empty-state
            title="Nenhum aluguer encontrado"
            description="Ajuste os filtros para consultar outros alugueres."
        />
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">Cliente</th>
                    <th class="px-4 py-3">Equipamentos</th>
                    <th class="px-4 py-3">Período</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Valor</th>
                    <th class="px-4 py-3 text-right">Ações</th>
                </tr>
            </x-slot:head>

            @foreach ($rentals as $rental)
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
                    <td class="px-4 py-3 text-xs text-ink">
                        @foreach ($rental->equipment as $unit)
                            <div>{{ $unit->name }} <span class="font-mono text-ink-muted">(#{{ $unit->pin }})</span></div>
                        @endforeach
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs text-ink-muted">
                        {{ $rental->rental_date?->format('d/m/Y') }} → {{ $rental->max_return_date?->format('d/m/Y') }}
                        @if ($rental->return_date)
                            <div class="text-[11px] text-status-returned">Dev.: {{ $rental->return_date->format('d/m/Y') }}</div>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3">
                        <div class="flex flex-wrap items-center gap-1">
                            <x-badge :status="$rental->order_status" />
                            @if ($rental->isOverdue())
                                <x-badge status="overdue" label="Em atraso" />
                            @endif
                        </div>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold">
                        <x-price :amount="$rental->price ?? 0" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right">
                        <a href="{{ route('admin.rentals.show', $rental) }}" class="btn btn-secondary btn-sm">Gerir</a>
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if ($rentals->hasPages())
            <div class="mt-6">{{ $rentals->links() }}</div>
        @endif
    @endif
@endsection
