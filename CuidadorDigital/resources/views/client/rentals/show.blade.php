@extends('layouts.app')

@section('title', 'Aluguer #' . $rental->id_record . ' — Alugueres Construção Civil Lda.')

@section('content')
    @php
        $client = auth('client')->user();
        $status = $rental->order_status;
        $canPay = $rental->state()->can('pay');
        $canCancel = $rental->state()->can('cancel') && ($client?->can('cancel', $rental) ?? false);
        $canExtend = $rental->state()->can('extend') && ($client?->can('extend', $rental) ?? false);
        $canReturn = $rental->state()->can('return') && ($client?->can('return', $rental) ?? false);
        $canSupport = in_array($status, [\App\Enums\RentalStatus::Reserved, \App\Enums\RentalStatus::Active], true)
            && ($client?->can('requestSupport', $rental) ?? false);

        $supportTypeLabels = \App\Http\Controllers\Client\SupportRequestController::SUPPORT_TYPES;
    @endphp

    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Painel do cliente', 'href' => route('client.dashboard')],
        ['label' => 'Os meus alugueres', 'href' => route('client.rentals.index')],
        ['label' => 'Aluguer #' . $rental->id_record],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-center">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-3xl font-bold tracking-tight text-ink">
                    Aluguer #{{ $rental->id_record }}
                </h1>
                <x-badge :status="$status" />
                @if ($rental->isOverdue())
                    <x-badge status="overdue" label="Em atraso" />
                @endif
            </div>
            <p class="mt-1 text-sm text-ink-muted">
                Período: <strong class="text-ink">{{ $rental->rental_date->format('d/m/Y') }}</strong>
                a <strong class="text-ink">{{ $rental->max_return_date->format('d/m/Y') }}</strong>
                ({{ $rental->days() }} {{ $rental->days() === 1 ? 'dia' : 'dias' }})
            </p>
        </div>

        <a href="{{ route('client.rentals.index') }}" class="text-sm font-semibold text-ink hover:text-brand-700 hover:underline">
            ← Voltar aos meus alugueres
        </a>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
        {{-- Main Details --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Equipment Lines --}}
            <x-card padding="p-0">
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">
                        Equipamentos ({{ $rental->equipment->count() }})
                    </h2>
                </x-slot:header>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
                        <thead class="bg-secondary text-xs font-semibold uppercase tracking-wider text-white">
                            <tr>
                                <th scope="col" class="px-6 py-3">Equipamento</th>
                                <th scope="col" class="px-6 py-3">PIN</th>
                                <th scope="col" class="px-6 py-3">Armazém</th>
                                <th scope="col" class="px-6 py-3 text-right">Tarifa/dia</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            @foreach ($rental->equipment as $unit)
                                <tr>
                                    <td class="px-6 py-3.5">
                                        <a href="{{ route('catalog.show', $unit) }}" class="font-semibold text-ink hover:text-brand-700 hover:underline">
                                            {{ $unit->name }}
                                        </a>
                                        <p class="text-xs text-ink-muted">{{ $unit->category?->name }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-3.5 font-mono text-xs font-semibold text-ink">
                                        #{{ $unit->pin }}
                                    </td>
                                    <td class="px-6 py-3.5 text-xs text-ink-muted">
                                        {{ $unit->location?->name ?? $unit->location?->address ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-3.5 text-right font-semibold text-ink">
                                        <x-price :amount="$unit->daily_price" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            {{-- Rental Info & Destination --}}
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">Detalhes da reserva</h2>
                </x-slot:header>

                <dl class="divide-y divide-stone-200 text-sm">
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Data de início</dt>
                        <dd class="text-ink sm:col-span-2">{{ $rental->rental_date->format('d/m/Y') }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Devolução prevista</dt>
                        <dd class="text-ink sm:col-span-2">{{ $rental->max_return_date->format('d/m/Y') }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Devolução efetiva</dt>
                        <dd class="text-ink sm:col-span-2">
                            {{ $rental->return_date?->format('d/m/Y') ?? 'Ainda não devolvido' }}
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Destino / Entrega</dt>
                        <dd class="text-ink sm:col-span-2">
                            @if ($rental->destination)
                                <span class="font-semibold">{{ $rental->destination->name }}</span>
                                <span class="block text-xs text-ink-muted">
                                    {{ $rental->destination->address }}
                                    @if ($rental->destination->postal_code)
                                        · {{ $rental->destination->postal_code }}
                                    @endif
                                </span>
                            @else
                                Levantamento no armazém
                            @endif
                        </dd>
                    </div>
                    @if ($rental->description)
                        <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                            <dt class="font-semibold text-ink-muted">Observações</dt>
                            <dd class="text-ink sm:col-span-2">{{ $rental->description }}</dd>
                        </div>
                    @endif
                </dl>
            </x-card>

            {{-- Payments --}}
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">
                        Pagamentos ({{ $rental->payments->count() }})
                    </h2>
                </x-slot:header>

                @if ($rental->payments->isNotEmpty())
                    <ul class="divide-y divide-stone-200 text-sm">
                        @foreach ($rental->payments->sortByDesc('id_payment') as $payment)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-3 first:pt-0 last:pb-0">
                                <div>
                                    <p class="font-semibold text-ink">
                                        Cartão •••• {{ $payment->card_last4 }}
                                        <span class="font-normal text-ink-muted">({{ $payment->card_holder }})</span>
                                    </p>
                                    <p class="text-xs text-ink-muted">
                                        {{ $payment->paid_at?->format('d/m/Y H:i') }}
                                        @if ($payment->id_order)
                                            · Prolongamento #{{ $payment->id_order }}
                                        @endif
                                    </p>
                                </div>
                                <span class="font-display text-base font-bold text-ink">
                                    <x-price :amount="$payment->amount" />
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-ink-muted">
                        Ainda não existem pagamentos registados para este aluguer.
                    </p>
                @endif
            </x-card>

            {{-- Orders (Support & Extensions) --}}
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">
                        Pedidos ({{ $rental->orders->count() }})
                    </h2>
                </x-slot:header>

                @if ($rental->orders->isNotEmpty())
                    <ul class="divide-y divide-stone-200 text-sm">
                        @foreach ($rental->orders->sortByDesc('id') as $order)
                            <li class="flex flex-wrap items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div class="space-y-1">
                                    <p class="font-semibold text-ink">
                                        @if ($order->type === 'extension')
                                            Prolongamento
                                        @else
                                            Assistência técnica
                                            @if ($order->support_type && isset($supportTypeLabels[$order->support_type]))
                                                · {{ $supportTypeLabels[$order->support_type] }}
                                            @endif
                                        @endif
                                        <span class="font-mono text-xs text-ink-muted">#{{ $order->id }}</span>
                                    </p>

                                    @if ($order->description)
                                        <p class="text-xs text-ink-muted">{{ $order->description }}</p>
                                    @endif

                                    @if ($order->requested_return_date)
                                        <p class="text-xs text-ink-muted">
                                            Nova data limite: <strong class="text-ink">{{ $order->requested_return_date->format('d/m/Y') }}</strong>
                                        </p>
                                    @endif

                                    @if ($order->type === 'support')
                                        <p class="text-xs text-ink-muted">
                                            Técnicos:
                                            @if ($order->technicians->isNotEmpty())
                                                <span class="font-medium text-ink">
                                                    {{ $order->technicians->pluck('name')->implode(', ') }}
                                                </span>
                                            @else
                                                <span>Aguarda atribuição</span>
                                            @endif
                                        </p>
                                    @endif

                                    @if ($order->created_at)
                                        <p class="text-[11px] text-ink-muted">
                                            Registado em {{ $order->created_at->format('d/m/Y H:i') }}
                                        </p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-3">
                                    <x-badge :status="$order->status" />
                                    <span class="font-semibold text-ink">
                                        @if ($order->type === 'support' && (float) $order->price <= 0.0)
                                            <span class="text-status-returned">Incluído</span>
                                        @else
                                            <x-price :amount="$order->price" />
                                        @endif
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-ink-muted">
                        Sem pedidos de prolongamento ou assistência técnica registados.
                    </p>
                @endif
            </x-card>
        </div>

        {{-- Right Sidebar: Price Breakdown & Actions --}}
        <aside class="space-y-6 lg:col-span-1">
            {{-- Price Summary --}}
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">Resumo financeiro</h2>
                </x-slot:header>

                @if ($quoteBreakdown)
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">Subtotal ({{ $quoteBreakdown->days }} {{ $quoteBreakdown->days === 1 ? 'dia' : 'dias' }})</dt>
                            <dd class="font-medium text-ink"><x-price :amount="$quoteBreakdown->subtotal" /></dd>
                        </div>
                        @if ($quoteBreakdown->discount > 0)
                            <div class="flex justify-between text-status-returned">
                                <dt>Desconto de duração</dt>
                                <dd class="font-semibold">-<x-price :amount="$quoteBreakdown->discount" /></dd>
                            </div>
                        @endif
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">Entrega</dt>
                            <dd class="font-medium text-ink">
                                @if ($quoteBreakdown->delivery > 0)
                                    <x-price :amount="$quoteBreakdown->delivery" />
                                @else
                                    Grátis
                                @endif
                            </dd>
                        </div>
                        <div class="flex justify-between border-t border-stone-200 pt-3 font-display text-xl font-bold text-ink">
                            <dt>Total do contrato</dt>
                            <dd><x-price :amount="$rental->price ?? $quoteBreakdown->total" /></dd>
                        </div>
                    </dl>
                @else
                    <div class="flex justify-between font-display text-xl font-bold text-ink">
                        <span>Total</span>
                        <x-price :amount="$rental->price ?? 0" />
                    </div>
                @endif
            </x-card>

            {{-- State-based Actions --}}
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">Ações disponíveis</h2>
                </x-slot:header>

                <div class="space-y-3">
                    @if ($canPay)
                        <a href="{{ route('payment.create', $rental) }}" class="btn btn-primary btn-lg w-full">
                            Pagar agora
                        </a>
                    @endif

                    @if ($canExtend)
                        <a
                            href="{{ route('client.rentals.extend.create', $rental) }}"
                            class="btn btn-primary w-full"
                        >
                            Prolongar aluguer
                        </a>
                    @endif

                    @if ($canSupport)
                        <a
                            href="{{ route('client.rentals.support.create', $rental) }}"
                            class="btn btn-secondary w-full"
                        >
                            Pedir assistência técnica
                        </a>
                    @endif

                    @if ($canReturn)
                        <button type="button" data-modal-open="return-rental-modal" class="btn btn-ghost w-full">
                            Devolver equipamento
                        </button>
                    @endif

                    @if ($canCancel)
                        <button type="button" data-modal-open="cancel-rental-modal" class="btn btn-danger w-full">
                            Cancelar aluguer
                        </button>
                    @endif

                    @if (! $canPay && ! $canCancel && ! $canExtend && ! $canSupport && ! $canReturn)
                        <p class="text-sm text-ink-muted">
                            Este aluguer encontra-se concluído ou cancelado. Não existem ações pendentes.
                        </p>
                    @endif
                </div>
            </x-card>
        </aside>
    </div>

    @if ($canReturn)
        <x-modal-confirm
            id="return-rental-modal"
            title="Registar devolução do aluguer #{{ $rental->id_record }}"
            message="Confirma que os equipamentos foram devolvidos hoje? O aluguer será marcado como concluído e os equipamentos ficarão disponíveis."
            :action="route('client.rentals.return', $rental)"
            method="POST"
            confirm-label="Confirmar devolução"
            confirm-variant="primary"
        />
    @endif

    @if ($canCancel)
        <x-modal-confirm
            id="cancel-rental-modal"
            title="Cancelar aluguer #{{ $rental->id_record }}"
            message="Tem a certeza que pretende cancelar este aluguer? Os equipamentos reservados serão imediatamente libertados."
            :action="route('client.rentals.cancel', $rental)"
            method="POST"
            confirm-label="Sim, cancelar aluguer"
        />
    @endif
@endsection
