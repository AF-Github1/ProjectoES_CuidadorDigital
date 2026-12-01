@extends('layouts.app')

@section('title', 'Pedido #' . $order->id . ' — Administração')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Pedidos', 'href' => route('admin.orders.index')],
        ['label' => 'Pedido #' . $order->id],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-center">
        <div>
            <div class="flex items-center gap-3">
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
                                ({{ $order->support_type }})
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
                            <dt class="font-semibold text-ink-muted">Nova data limite</dt>
                            <dd class="text-ink sm:col-span-2">{{ $order->requested_return_date->format('d/m/Y') }}</dd>
                        </div>
                    @endif
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Técnicos atribuídos</dt>
                        <dd class="text-ink sm:col-span-2">
                            {{ $order->technicians->isNotEmpty() ? $order->technicians->pluck('name')->implode(', ') : 'Nenhum técnico atribuído' }}
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Descrição</dt>
                        <dd class="text-ink sm:col-span-2">{{ $order->description ?? '—' }}</dd>
                    </div>
                </dl>
            </x-card>
        </div>

        <aside class="lg:col-span-1">
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">Resolução do pedido</h2>
                </x-slot:header>

                @can('admin.process-rentals')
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
                            <div>
                                <label for="resolve-technicians" class="form-label">Atribuir / reatribuir técnicos</label>
                                <select
                                    id="resolve-technicians"
                                    name="technicians[]"
                                    multiple
                                    size="5"
                                    class="input mt-1.5"
                                >
                                    @foreach ($technicians as $tech)
                                        <option
                                            value="{{ $tech->id_technician }}"
                                            @selected(in_array($tech->id_technician, old('technicians', $assignedIds)))
                                        >
                                            {{ $tech->name }}
                                            @if ($tech->baseLocation)
                                                ({{ $tech->baseLocation->name ?? $tech->baseLocation->address }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-ink-muted">
                                    Segure Ctrl/Cmd para selecionar vários técnicos. O primeiro selecionado fica como responsável.
                                </p>
                                @error('technicians')<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                        @endif

                        <button type="submit" class="btn btn-primary w-full">
                            Guardar atualização
                        </button>
                    </form>
                @else
                    <p class="text-sm text-ink-muted">
                        Conta só de leitura — sem permissão para atualizar pedidos.
                    </p>
                @endcan
            </x-card>
        </aside>
    </div>
@endsection
