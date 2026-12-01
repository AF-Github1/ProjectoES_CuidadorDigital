@extends('layouts.app')

@section('title', 'Confirmação de reserva — Aluguer #' . $rental->id_record)

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Os meus alugueres', 'href' => route('client.rentals.index')],
        ['label' => 'Aluguer #' . $rental->id_record, 'href' => route('client.rentals.show', $rental)],
        ['label' => 'Confirmação'],
    ]" />

    <div class="mx-auto max-w-3xl">
        <div class="card border-t-4 border-t-status-returned p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-status-returned">
                        Reserva confirmada
                    </p>
                    <h1 class="mt-1 font-display text-2xl font-bold text-ink sm:text-3xl">
                        Pagamento simulado concluído!
                    </h1>
                </div>
                <x-badge :status="$rental->order_status" />
            </div>

            <p class="mt-3 text-sm text-ink-muted">
                O seu aluguer <strong class="font-mono text-ink">#{{ $rental->id_record }}</strong> encontra-se confirmado e os equipamentos estão reservados exclusivamente para o período escolhido.
            </p>

            <dl class="mt-6 grid grid-cols-1 gap-4 border-y border-stone-200 py-5 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Período</dt>
                    <dd class="mt-1 font-semibold text-ink">
                        {{ $rental->rental_date->format('d/m/Y') }} a {{ $rental->max_return_date->format('d/m/Y') }}
                        ({{ $rental->days() }} {{ $rental->days() === 1 ? 'dia' : 'dias' }})
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Destino</dt>
                    <dd class="mt-1 font-semibold text-ink">
                        {{ $rental->destination ? ($rental->destination->name ?? $rental->destination->address) : 'Levantamento no armazém' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Valor pago</dt>
                    <dd class="mt-1 font-display text-lg font-bold text-ink">
                        <x-price :amount="$payment?->amount ?? $rental->price" />
                    </dd>
                </div>

                @if ($payment)
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Cartão (simulado)</dt>
                        <dd class="mt-1 font-mono text-ink">
                            •••• •••• •••• {{ $payment->card_last4 }}
                            <span class="font-sans text-xs text-ink-muted">({{ $payment->card_holder }})</span>
                        </dd>
                    </div>
                @endif
            </dl>

            <div class="mt-6">
                <h2 class="font-display text-sm font-bold uppercase tracking-wider text-ink">
                    Equipamentos reservados
                </h2>
                <ul class="mt-3 divide-y divide-stone-200 border border-stone-200 text-sm">
                    @foreach ($rental->equipment as $unit)
                        <li class="flex items-center justify-between px-4 py-3">
                            <span class="font-medium text-ink">{{ $unit->name }}</span>
                            <span class="font-mono text-xs text-ink-muted">PIN #{{ $unit->pin }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:justify-between">
                <a href="{{ route('client.rentals.show', $rental) }}" class="btn btn-primary btn-lg">
                    Ver detalhes do aluguer
                </a>

                <a href="{{ route('client.rentals.index') }}" class="btn btn-ghost btn-lg">
                    Ir para os meus alugueres
                </a>
            </div>
        </div>
    </div>
@endsection
