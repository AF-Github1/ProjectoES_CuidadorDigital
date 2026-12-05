@extends('layouts.app')

@section('title', 'Aluguer #' . $rental->id_record . ' — Administração')

@section('content')
    @php
        $admin = auth('admin')->user();
        $canDeliver = $rental->state()->can('deliver');
        $canReturn = $rental->state()->can('return');
        $canCancel = $rental->state()->can('cancel');
        $claimedByMe = $admin ? $rental->isClaimedBy($admin) : false;
        $claimedByOther = $admin ? $rental->isClaimedByOther($admin) : false;
        $lockedByOther = $claimedByOther && ! ($admin?->isFull() ?? false);
        $hasAnyAction = ($admin?->can('admin.process-rentals') && ($canDeliver || $canReturn))
            || ($admin?->can('admin.force-edit-clients'));
    @endphp

    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Alugueres', 'href' => route('admin.rentals.index')],
        ['label' => 'Aluguer #' . $rental->id_record],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-center">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-3xl font-bold tracking-tight text-ink">
                    Aluguer #{{ $rental->id_record }}
                </h1>
                <x-badge :status="$rental->order_status" />
                @if ($rental->isOverdue())
                    <x-badge status="overdue" label="Em atraso" />
                @endif
            </div>
            @if ($rental->client)
                <p class="mt-1 text-sm text-ink-muted">
                    Cliente:
                    <a href="{{ route('admin.clients.show', $rental->client) }}" class="font-semibold text-brand-700 hover:underline">
                        {{ $rental->client->name }}
                    </a>
                    ({{ $rental->client->email }})
                </p>
            @endif
        </div>

        <a href="{{ route('admin.rentals.index') }}" class="btn btn-ghost">
            ← Voltar aos alugueres
        </a>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
        {{-- Left Details --}}
        <div class="space-y-6 lg:col-span-2">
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
                                    <td class="px-6 py-3">
                                        <a href="{{ route('admin.equipment.show', $unit) }}" class="font-semibold text-ink hover:text-brand-700 hover:underline">
                                            {{ $unit->name }}
                                        </a>
                                        @if ($unit->trashed())
                                            <x-badge status="discarded" class="ml-1.5" />
                                        @endif
                                    </td>
                                    <td class="px-6 py-3 font-mono text-xs font-semibold">#{{ $unit->pin }}</td>
                                    <td class="px-6 py-3 text-xs text-ink-muted">{{ $unit->location?->name ?? '—' }}</td>
                                    <td class="px-6 py-3 text-right font-semibold"><x-price :amount="$unit->daily_price" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">Dados do contrato</h2>
                </x-slot:header>

                <dl class="divide-y divide-stone-200 text-sm">
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Data de início</dt>
                        <dd class="text-ink sm:col-span-2">{{ $rental->rental_date?->format('d/m/Y') }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Devolução prevista</dt>
                        <dd class="text-ink sm:col-span-2">{{ $rental->max_return_date?->format('d/m/Y') }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Devolução efetiva</dt>
                        <dd class="text-ink sm:col-span-2">{{ $rental->return_date?->format('d/m/Y') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Destino</dt>
                        <dd class="text-ink sm:col-span-2">
                            {{ $rental->destination ? ($rental->destination->name . ' — ' . $rental->destination->address) : 'Levantamento no armazém' }}
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Preço total</dt>
                        <dd class="font-display text-lg font-bold text-ink sm:col-span-2"><x-price :amount="$rental->price ?? 0" /></dd>
                    </div>
                    @if ($rental->description)
                        <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                            <dt class="font-semibold text-ink-muted">Descrição</dt>
                            <dd class="whitespace-pre-line break-words text-ink sm:col-span-2">{{ $rental->description }}</dd>
                        </div>
                    @endif
                </dl>
            </x-card>

            {{-- Payments --}}
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">Pagamentos ({{ $rental->payments->count() }})</h2>
                </x-slot:header>

                @if ($rental->payments->isEmpty())
                    <p class="text-sm text-ink-muted">Sem pagamentos registados.</p>
                @else
                    <ul class="divide-y divide-stone-200 text-sm">
                        @foreach ($rental->payments as $payment)
                            <li class="flex items-center justify-between py-2.5 first:pt-0 last:pb-0">
                                <div>
                                    <p class="font-semibold text-ink">Cartão •••• {{ $payment->card_last4 }} ({{ $payment->card_holder }})</p>
                                    <p class="text-xs text-ink-muted">{{ $payment->paid_at?->format('d/m/Y H:i') }}</p>
                                </div>
                                <span class="font-bold text-ink"><x-price :amount="$payment->amount" /></span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            {{-- Orders --}}
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">Pedidos ({{ $rental->orders->count() }})</h2>
                </x-slot:header>

                @if ($rental->orders->isEmpty())
                    <p class="text-sm text-ink-muted">Sem pedidos associados.</p>
                @else
                    <ul class="divide-y divide-stone-200 text-sm">
                        @foreach ($rental->orders as $order)
                            <li class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                                <div>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-brand-700 hover:underline">
                                        Pedido #{{ $order->id }} ({{ $order->type === 'extension' ? 'Prolongamento' : 'Assistência' }})
                                    </a>
                                    @if ($order->technicians->isNotEmpty())
                                        <p class="text-xs text-ink-muted">
                                            Técnicos: {{ $order->technicians->pluck('name')->implode(', ') }}
                                        </p>
                                    @endif
                                </div>
                                <x-badge :status="$order->status" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        {{-- Right Admin Action Bar --}}
        <aside class="space-y-6 lg:col-span-1">
            @if ($rental->isOverdue())
                <x-card>
                    <x-slot:header>
                        <h2 class="font-display text-lg font-bold text-ink">Gestão de atraso (ticket)</h2>
                    </x-slot:header>

                    <div class="space-y-3 text-sm">
                        @if ($claimedByMe)
                            <p class="font-semibold text-brand-800">Em tratamento por si.</p>
                        @elseif ($claimedByOther)
                            <p class="text-ink">
                                Atribuído a <strong>{{ $rental->claimedBy?->name ?? 'outro administrador' }}</strong>.
                            </p>
                        @else
                            <p class="text-ink-muted">Este atraso encontra-se na lista de espera.</p>
                        @endif

                        @can('admin.process-rentals')
                            <div class="flex flex-wrap gap-2 pt-1">
                                @if (! $claimedByMe && (! $claimedByOther || ($admin?->isFull() ?? false)))
                                    <form method="POST" action="{{ route('admin.tickets.rentals.claim', $rental) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-sm">Assumir</button>
                                    </form>
                                @endif

                                @if ($claimedByMe || ($claimedByOther && ($admin?->isFull() ?? false)))
                                    <form method="POST" action="{{ route('admin.tickets.rentals.release', $rental) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-ghost btn-sm">Libertar</button>
                                    </form>
                                @endif
                            </div>
                        @endcan
                    </div>
                </x-card>
            @endif

            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">Ações de administração</h2>
                </x-slot:header>

                <div class="space-y-4">
                    @can('admin.process-rentals')
                        @if ($canDeliver)
                            <form method="POST" action="{{ route('admin.rentals.deliver', $rental) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary w-full">
                                    Registar entrega (ativar)
                                </button>
                            </form>
                        @endif

                        @if ($canReturn)
                            @if ($lockedByOther)
                                <x-alert type="warning" :dismissible="false">
                                    Atraso em tratamento por <strong>{{ $rental->claimedBy?->name ?? 'outro administrador' }}</strong>. Apenas o responsável ou um administrador completo pode registar a devolução.
                                </x-alert>
                            @else
                                <form method="POST" action="{{ route('admin.rentals.return', $rental) }}" class="space-y-3 border border-stone-200 bg-accent-50 p-4">
                                    @csrf
                                    <div>
                                        <label for="admin-return-date" class="form-label">Data de devolução</label>
                                        <input
                                            id="admin-return-date"
                                            name="return_date"
                                            type="date"
                                            min="{{ $rental->rental_date?->toDateString() }}"
                                            value="{{ old('return_date', today()->toDateString()) }}"
                                            class="input mt-1.5 @error('return_date') input-error @enderror"
                                        >
                                        @error('return_date')<p class="form-error">{{ $message }}</p>@enderror
                                    </div>
                                    <button type="submit" class="btn btn-secondary w-full">
                                        Registar devolução
                                    </button>
                                </form>
                            @endif
                        @endif
                    @endcan

                    @can('admin.force-edit-clients')
                        <a href="{{ route('admin.rentals.edit', $rental) }}" class="btn btn-secondary w-full">
                            Forçar alteração
                        </a>

                        @if ($canCancel)
                            <button
                                type="button"
                                data-modal-open="admin-cancel-rental-modal"
                                class="btn btn-danger w-full"
                            >
                                Cancelar aluguer
                            </button>
                        @endif
                    @endcan

                    @cannot('admin.process-rentals')
                        <p class="text-sm text-ink-muted">
                            Conta só de leitura — não existem ações de edição disponíveis.
                        </p>
                    @else
                        @if (! $hasAnyAction)
                            <p class="text-sm text-ink-muted">
                                Este aluguer encontra-se concluído ou cancelado — não existem ações operacionais pendentes.
                            </p>
                        @endif
                    @endcannot
                </div>
            </x-card>
        </aside>
    </div>

    @can('admin.force-edit-clients')
        @if ($canCancel)
            <x-modal-confirm
                id="admin-cancel-rental-modal"
                title="Cancelar aluguer #{{ $rental->id_record }}"
                message="Tem a certeza que pretende cancelar este aluguer? A ação será registada no histórico de auditoria."
                :action="route('admin.rentals.cancel', $rental)"
                method="POST"
                confirm-label="Sim, cancelar aluguer"
            />
        @endif
    @endcan
@endsection
