@extends('layouts.app')

@section('title', 'Pedidos — Administração — Alugueres Construção Civil Lda.')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Pedidos'],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 xl:flex-row xl:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Fila de pedidos</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                Suporte técnico &amp; prolongamentos
            </h1>
            <p class="mt-1 text-sm text-ink-muted">
                @if ($selectedCategory)
                    A filtrar por categoria: <strong class="text-ink">{{ $selectedCategory->name }}</strong>
                @else
                    Selecione uma categoria de equipamento para analisar pedidos por tipologia.
                @endif
            </p>
        </div>

        <form method="GET" action="{{ route('admin.orders.index') }}" class="flex w-full flex-wrap items-end gap-2 xl:w-auto">
            <div class="w-full sm:w-auto">
                <label for="order-category" class="form-label">Categoria</label>
                <select id="order-category" name="category" class="input mt-1 w-full sm:w-52">
                    <option value="">Todas as categorias</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id_category }}" @selected($filters['category'] === $cat->id_category)>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-auto">
                <label for="order-type" class="form-label">Tipo</label>
                <select id="order-type" name="type" class="input mt-1 w-full sm:w-40">
                    <option value="">Todos</option>
                    <option value="support" @selected($filters['type'] === 'support')>Assistência</option>
                    <option value="extension" @selected($filters['type'] === 'extension')>Prolongamento</option>
                </select>
            </div>

            <div class="w-full sm:w-auto">
                <label for="order-status" class="form-label">Estado</label>
                <select id="order-status" name="status" class="input mt-1 w-full sm:w-40">
                    <option value="">Todos</option>
                    <option value="pending" @selected($filters['status'] === 'pending')>Pendente</option>
                    <option value="approved" @selected($filters['status'] === 'approved')>Aprovado</option>
                    <option value="completed" @selected($filters['status'] === 'completed')>Concluído</option>
                    <option value="rejected" @selected($filters['status'] === 'rejected')>Rejeitado</option>
                </select>
            </div>

            @if ($admin->isFull())
                <label class="inline-flex cursor-pointer items-center gap-2 border border-stone-300 bg-surface px-3 py-2 text-xs font-semibold text-ink">
                    <input
                        type="checkbox"
                        name="show_claimed"
                        value="1"
                        @checked($filters['show_claimed'])
                        class="h-4 w-4 accent-brand-500"
                    >
                    <span>Mostrar atribuídos a outros</span>
                </label>
            @endif

            <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-ghost btn-sm">Limpar</a>
        </form>
    </div>

    {{-- Category-aware Breakdown Cards --}}
    <section aria-label="Resumo dos pedidos filtrados" class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
        <x-stat-card
            label="Pendentes"
            :value="(string) $statusBreakdown['pending']"
            :subtitle="$selectedCategory ? $selectedCategory->name : 'Na vista atual'"
        />
        <x-stat-card
            label="Aprovados"
            :value="(string) $statusBreakdown['approved']"
            :subtitle="$selectedCategory ? $selectedCategory->name : 'Na vista atual'"
        />
        <x-stat-card
            label="Concluídos"
            :value="(string) $statusBreakdown['completed']"
            :subtitle="$selectedCategory ? $selectedCategory->name : 'Na vista atual'"
        />
        <x-stat-card
            label="Rejeitados"
            :value="(string) $statusBreakdown['rejected']"
            :subtitle="$selectedCategory ? $selectedCategory->name : 'Na vista atual'"
        />
    </section>

    @if ($orders->isEmpty())
        <x-empty-state
            title="Sem pedidos encontrados"
            description="Não existem pedidos de suporte ou prolongamento visíveis para os filtros selecionados."
        />
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-4 py-3">#</th>
                    <th scope="col" class="px-4 py-3">Tipo</th>
                    <th scope="col" class="px-4 py-3">Cliente</th>
                    <th scope="col" class="px-4 py-3">Aluguer &amp; Categorias</th>
                    <th scope="col" class="px-4 py-3">Técnicos</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                    <th scope="col" class="px-4 py-3">Ticket</th>
                    <th scope="col" class="px-4 py-3 text-right">Valor</th>
                    <th scope="col" class="px-4 py-3 text-right">Ações</th>
                </tr>
            </x-slot:head>

            @foreach ($orders as $order)
                @php
                    $cats = $order->rental?->equipment->pluck('category.name')->filter()->unique()->values() ?? collect();
                    $claimedByMe = $order->isClaimedBy($admin);
                    $claimedByOther = $order->isClaimedByOther($admin);
                @endphp
                <tr class="hover:bg-accent-50">
                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold">#{{ $order->id }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs font-semibold">
                        {{ $order->type === 'extension' ? 'Prolongamento' : 'Assistência' }}
                    </td>
                    <td class="px-4 py-3 text-sm">
                        @if ($order->client)
                            <a href="{{ route('admin.clients.show', $order->client) }}" class="font-semibold text-brand-700 hover:underline">
                                {{ $order->client->name }}
                            </a>
                        @else
                            —
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs">
                        @if ($order->rental)
                            <a href="{{ route('admin.rentals.show', $order->rental) }}" class="font-mono font-semibold text-brand-700 hover:underline">
                                #{{ $order->id_record }}
                            </a>
                        @else
                            <span class="font-mono">#{{ $order->id_record }}</span>
                        @endif
                        @if ($cats->isNotEmpty())
                            <p class="mt-0.5 text-[11px] text-ink-muted">{{ $cats->implode(', ') }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs text-ink-muted">
                        {{ $order->technicians->isNotEmpty() ? $order->technicians->pluck('name')->implode(', ') : '—' }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3"><x-badge :status="$order->status" /></td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs">
                        @if ($order->status === 'pending')
                            @if ($claimedByMe)
                                <span class="border border-brand-500 bg-brand-50 px-2 py-0.5 font-semibold text-brand-800">
                                    Por si
                                </span>
                            @elseif ($claimedByOther)
                                <span class="border border-stone-300 bg-accent-100 px-2 py-0.5 text-ink">
                                    {{ $order->claimedBy?->name ?? 'Outro' }}
                                </span>
                            @else
                                <span class="text-ink-muted">Lista de espera</span>
                            @endif
                        @else
                            <span class="text-ink-muted">—</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold">
                        @if ($order->type === 'support' && (float) $order->price <= 0.0)
                            <span class="text-status-returned">Incluído</span>
                        @else
                            <x-price :amount="$order->price" />
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right">
                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                            @if ($order->status === 'pending')
                                @can('admin.process-rentals')
                                    @if (! $claimedByMe && (! $claimedByOther || $admin->isFull()))
                                        <form method="POST" action="{{ route('admin.tickets.orders.claim', $order) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-primary btn-sm">Assumir</button>
                                        </form>
                                    @endif

                                    @if ($claimedByMe || ($claimedByOther && $admin->isFull()))
                                        <form method="POST" action="{{ route('admin.tickets.orders.release', $order) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-ghost btn-sm">Libertar</button>
                                        </form>
                                    @endif
                                @endcan
                            @endif
                            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-secondary btn-sm">Gerir</a>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if ($orders->hasPages())
            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    @endif
@endsection
