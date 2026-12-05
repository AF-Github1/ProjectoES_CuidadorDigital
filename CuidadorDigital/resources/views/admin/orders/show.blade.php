@extends('layouts.app')

@section('title', 'Pedido #' . $order->id . ' — Administração')

@section('content')
    @php
        $admin = auth('admin')->user();
        $supportTypeLabels = \App\Http\Controllers\Client\SupportRequestController::SUPPORT_TYPES;
        $claimedByMe = $admin ? $order->isClaimedBy($admin) : false;
        $claimedByOther = $admin ? $order->isClaimedByOther($admin) : false;
        $lockedByOther = $claimedByOther && ! ($admin?->isFull() ?? false);
        $selectedTechIds = array_map('intval', old('technicians', $assignedIds));
        $selectedLeadId = (int) old('lead_technician', $order->id_lead_technician ?? ($assignedIds[0] ?? 0));
    @endphp

    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Pedidos', 'href' => route('admin.orders.index')],
        ['label' => 'Pedido #' . $order->id],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-center">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-3xl font-bold tracking-tight text-ink">
                    Pedido #{{ $order->id }}
                </h1>
                <x-badge :status="$order->status" />
            </div>
            <p class="mt-1 text-sm text-ink-muted">
                {{ $order->type === 'extension' ? 'Pedido de prolongamento' : 'Pedido de assistência técnica' }}
                · Aluguer
                @if ($order->rental)
                    <a href="{{ route('admin.rentals.show', $order->rental) }}" class="font-mono font-semibold text-brand-700 hover:underline">
                        #{{ $order->id_record }}
                    </a>
                @else
                    #{{ $order->id_record }}
                @endif
            </p>
        </div>

        <a href="{{ route('admin.orders.index') }}" class="btn btn-ghost">
            ← Voltar aos pedidos
        </a>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">Detalhes do pedido</h2>
                </x-slot:header>

                <dl class="divide-y divide-stone-200 text-sm">
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Cliente</dt>
                        <dd class="text-ink sm:col-span-2">
                            @if ($order->client)
                                <a href="{{ route('admin.clients.show', $order->client) }}" class="font-semibold text-brand-700 hover:underline">
                                    {{ $order->client->name }}
                                </a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Tipo</dt>
                        <dd class="text-ink sm:col-span-2">
                            {{ $order->type === 'extension' ? 'Prolongamento' : 'Assistência técnica' }}
                            @if ($order->support_type)
                                ({{ $supportTypeLabels[$order->support_type] ?? ucfirst($order->support_type) }})
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Valor</dt>
                        <dd class="font-semibold text-ink sm:col-span-2">
                            @if ($order->type === 'support' && (float) $order->price <= 0.0)
                                <span class="text-status-returned">Incluído no contrato</span>
                            @else
                                <x-price :amount="$order->price" />
                            @endif
                        </dd>
                    </div>
                    @if ($order->requested_return_date)
                        <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                            <dt class="font-semibold text-ink-muted">Data limite (atual → solicitada)</dt>
                            <dd class="text-ink sm:col-span-2">
                                @if ($order->rental?->max_return_date)
                                    <span class="text-ink-muted">{{ $order->rental->max_return_date->format('d/m/Y') }}</span>
                                    <span aria-hidden="true" class="mx-1">→</span>
                                @endif
                                <strong class="font-semibold">{{ $order->requested_return_date->format('d/m/Y') }}</strong>
                            </dd>
                        </div>
                    @endif
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Técnicos atribuídos</dt>
                        <dd class="text-ink sm:col-span-2">
                            @if ($order->technicians->isNotEmpty())
                                <ul class="flex flex-wrap gap-2">
                                    @foreach ($order->technicians as $assignedTech)
                                        <li class="inline-flex items-center gap-1.5 border border-stone-200 bg-accent-50 px-2.5 py-1 text-xs">
                                            <span class="font-semibold text-ink">{{ $assignedTech->name }}</span>
                                            @if ((int) $order->id_lead_technician === (int) $assignedTech->id_technician)
                                                <span class="bg-brand-500 px-1.5 py-0.5 text-[10px] font-bold uppercase text-secondary">Responsável</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                Nenhum técnico atribuído
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Descrição</dt>
                        <dd class="whitespace-pre-line break-words text-ink sm:col-span-2">{{ $order->description ?? '—' }}</dd>
                    </div>
                </dl>
            </x-card>
        </div>

        <aside class="space-y-6 lg:col-span-1">
            @if ($order->status === 'pending')
                <x-card>
                    <x-slot:header>
                        <h2 class="font-display text-lg font-bold text-ink">Gestão do ticket</h2>
                    </x-slot:header>

                    <div class="space-y-3 text-sm">
                        @if ($claimedByMe)
                            <p class="font-semibold text-brand-800">Em tratamento por si.</p>
                        @elseif ($claimedByOther)
                            <p class="text-ink">
                                Atribuído a <strong>{{ $order->claimedBy?->name ?? 'outro administrador' }}</strong>.
                            </p>
                        @else
                            <p class="text-ink-muted">Este pedido encontra-se na lista de espera.</p>
                        @endif

                        @can('admin.process-rentals')
                            <div class="flex flex-wrap gap-2 pt-1">
                                @if (! $claimedByMe && (! $claimedByOther || ($admin?->isFull() ?? false)))
                                    <form method="POST" action="{{ route('admin.tickets.orders.claim', $order) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-sm">Assumir</button>
                                    </form>
                                @endif

                                @if ($claimedByMe || ($claimedByOther && ($admin?->isFull() ?? false)))
                                    <form method="POST" action="{{ route('admin.tickets.orders.release', $order) }}">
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
                    <h2 class="font-display text-lg font-bold text-ink">Resolução do pedido</h2>
                </x-slot:header>

                @can('admin.process-rentals')
                    @if ($lockedByOther)
                        <x-alert type="warning" :dismissible="false">
                            Este pedido está em tratamento por <strong>{{ $order->claimedBy?->name ?? 'outro administrador' }}</strong>. Apenas o responsável ou um administrador completo pode alterá-lo.
                        </x-alert>
                    @else
                        <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="space-y-5">
                            @csrf
                            @method('PUT')

                            <div>
                                <label for="resolve-status" class="form-label">Estado <span class="text-status-overdue" aria-hidden="true">*</span></label>
                                <select id="resolve-status" name="status" required class="input mt-1.5 @error('status') input-error @enderror">
                                    <option value="pending" @selected(old('status', $order->status) === 'pending')>Pendente</option>
                                    <option value="approved" @selected(old('status', $order->status) === 'approved')>Aprovado</option>
                                    <option value="completed" @selected(old('status', $order->status) === 'completed')>Concluído</option>
                                    <option value="rejected" @selected(old('status', $order->status) === 'rejected')>Rejeitado</option>
                                </select>
                                @error('status')<p class="form-error">{{ $message }}</p>@enderror
                            </div>

                            @if ($order->type === 'support')
                                <fieldset>
                                    <legend class="form-label">Atribuir / reatribuir técnicos</legend>
                                    <div class="mt-2 max-h-56 space-y-2 overflow-y-auto border border-stone-200 bg-accent-50 p-3">
                                        @forelse ($technicians as $tech)
                                            <label class="flex cursor-pointer items-start gap-2.5 text-sm text-ink">
                                                <input
                                                    type="checkbox"
                                                    name="technicians[]"
                                                    value="{{ $tech->id_technician }}"
                                                    @checked(in_array((int) $tech->id_technician, $selectedTechIds, true))
                                                    class="mt-0.5 h-4 w-4 border-stone-400 accent-brand-500"
                                                >
                                                <span>
                                                    <span class="font-medium">{{ $tech->name }}</span>
                                                    @if ($tech->baseLocation)
                                                        <span class="block text-xs text-ink-muted">
                                                            {{ $tech->baseLocation->name ?? $tech->baseLocation->address }}
                                                        </span>
                                                    @endif
                                                </span>
                                            </label>
                                        @empty
                                            <p class="text-xs text-ink-muted">Sem técnicos disponíveis.</p>
                                        @endforelse
                                    </div>
                                    @error('technicians')<p class="form-error">{{ $message }}</p>@enderror
                                    @error('technicians.*')<p class="form-error">{{ $message }}</p>@enderror
                                </fieldset>

                                <div>
                                    <label for="resolve-lead-technician" class="form-label">Técnico responsável</label>
                                    <select
                                        id="resolve-lead-technician"
                                        name="lead_technician"
                                        class="input mt-1.5 @error('lead_technician') input-error @enderror"
                                    >
                                        <option value="">— Primeiro técnico selecionado —</option>
                                        @foreach ($technicians as $tech)
                                            <option
                                                value="{{ $tech->id_technician }}"
                                                @selected($selectedLeadId === (int) $tech->id_technician)
                                            >
                                                {{ $tech->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p class="mt-1 text-xs text-ink-muted">
                                        Se escolher um responsável, será automaticamente incluído na equipa atribuída.
                                    </p>
                                    @error('lead_technician')<p class="form-error">{{ $message }}</p>@enderror
                                </div>
                            @endif

                            <button type="submit" class="btn btn-primary w-full">
                                Guardar atualização
                            </button>
                        </form>
                    @endif
                @else
                    <p class="text-sm text-ink-muted">
                        Conta só de leitura — sem permissão para atualizar pedidos.
                    </p>
                @endcan
            </x-card>
        </aside>
    </div>
@endsection
