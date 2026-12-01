@extends('layouts.app')

@section('title', 'Os meus alugueres — Alugueres Construção Civil Lda.')

@section('content')
    @php
        $tabs = [
            'all' => 'Todos',
            'active' => 'Ativos',
            'reserved' => 'Reservados',
            'pending' => 'Pendentes de pagamento',
            'history' => 'Histórico',
        ];
    @endphp

    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Painel do cliente', 'href' => route('client.dashboard')],
        ['label' => 'Os meus alugueres'],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Área de cliente</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                Os meus alugueres
            </h1>
        </div>

        <a href="{{ route('catalog.index') }}" class="btn btn-primary">
            Novo aluguer
        </a>
    </div>

    {{-- Status Filter Tabs --}}
    <nav aria-label="Filtrar alugueres por estado" class="mb-6 flex flex-wrap gap-2 border-b border-stone-200 pb-3">
        @foreach ($tabs as $key => $label)
            @php
                $isActive = $tab === $key;
                $href = $key === 'all'
                    ? route('client.rentals.index')
                    : route('client.rentals.index', ['tab' => $key]);
            @endphp
            <a
                href="{{ $href }}"
                class="inline-flex items-center gap-2 border px-3.5 py-2 text-xs font-semibold uppercase tracking-wider transition-colors {{ $isActive ? 'border-secondary bg-secondary text-white' : 'border-stone-300 bg-surface text-ink hover:border-brand-500' }}"
            >
                <span>{{ $label }}</span>
                <span class="inline-flex min-w-5 items-center justify-center px-1.5 py-0.5 text-[11px] font-bold {{ $isActive ? 'bg-brand-500 text-secondary' : 'bg-accent-100 text-ink-muted' }}">
                    {{ $counts[$key] ?? 0 }}
                </span>
            </a>
        @endforeach
    </nav>

    @if ($rentals->isEmpty())
        <x-empty-state
            title="Sem alugueres nesta categoria"
            description="Ainda não existem alugueres registados para o filtro selecionado."
        >
            <x-slot:action>
                <a href="{{ route('catalog.index') }}" class="btn btn-primary">
                    Explorar catálogo
                </a>
            </x-slot:action>
        </x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">Equipamentos</th>
                    <th class="px-4 py-3">Período</th>
                    <th class="px-4 py-3">Destino</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3 text-right">Ações</th>
                </tr>
            </x-slot:head>

            @foreach ($rentals as $rental)
                <tr class="hover:bg-accent-50">
                    <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-bold text-ink">
                        #{{ $rental->id_record }}
                    </td>
                    <td class="px-4 py-3.5">
                        <ul class="space-y-0.5 text-sm font-medium text-ink">
                            @foreach ($rental->equipment as $unit)
                                <li>
                                    {{ $unit->name }}
                                    <span class="font-mono text-xs text-ink-muted">(#{{ $unit->pin }})</span>
                                </li>
                            @endforeach
                        </ul>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3.5 text-xs text-ink-muted">
                        {{ $rental->rental_date?->format('d/m/Y') }} → {{ $rental->max_return_date?->format('d/m/Y') }}
                        @if ($rental->return_date)
                            <div class="text-[11px] text-status-returned">
                                Devolvido em {{ $rental->return_date->format('d/m/Y') }}
                            </div>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-xs text-ink-muted">
                        {{ $rental->destination ? ($rental->destination->name ?? $rental->destination->address) : 'Levantamento no armazém' }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3.5">
                        <x-badge :status="$rental->order_status" />
                    </td>
                    <td class="whitespace-nowrap px-4 py-3.5 text-right font-semibold text-ink">
                        @if ($rental->price !== null)
                            <x-price :amount="$rental->price" />
                        @else
                            —
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3.5 text-right">
                        <div class="inline-flex items-center gap-2">
                            @if ($rental->order_status === \App\Enums\RentalStatus::PendingPayment)
                                <a href="{{ route('payment.create', $rental) }}" class="btn btn-primary btn-sm">
                                    Pagar
                                </a>
                            @endif
                            <a href="{{ route('client.rentals.show', $rental) }}" class="btn btn-secondary btn-sm">
                                Detalhes
                            </a>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if ($rentals->hasPages())
            <div class="mt-6">
                {{ $rentals->links() }}
            </div>
        @endif
    @endif
@endsection
