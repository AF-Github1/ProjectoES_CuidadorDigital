@extends('layouts.app')

@section('title', $equipment->name . ' — Equipamentos — Administração')

@section('content')
    @php
        $indexUrl = $equipment->trashed()
            ? route('admin.equipment.index', ['show' => 'discarded'])
            : route('admin.equipment.index');
    @endphp

    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Equipamentos', 'href' => $indexUrl],
        ['label' => 'PIN #' . $equipment->pin],
    ]" />

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 border-b border-stone-200 pb-5">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-3xl font-bold text-ink">{{ $equipment->name }}</h1>
                <x-badge :status="$currentStatus" />
            </div>
            <p class="mt-1 text-sm text-ink-muted">
                PIN <span class="font-mono font-semibold text-ink">#{{ $equipment->pin }}</span>
                · {{ $equipment->category?->name }}
                · {{ $equipment->location?->name ?? '—' }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ $indexUrl }}" class="btn btn-ghost btn-sm">← Voltar</a>
            @if (! $equipment->trashed())
                <a href="{{ route('catalog.show', $equipment) }}" class="btn btn-ghost btn-sm">Ver no catálogo</a>
                @can('admin.manage-inventory')
                    <a href="{{ route('admin.equipment.edit', $equipment) }}" class="btn btn-primary btn-sm">Editar</a>
                    <button type="button" data-modal-open="del-eq-show-{{ $equipment->pin }}" class="btn btn-danger btn-sm">
                        Descartar
                    </button>
                @endcan
            @else
                @can('admin.manage-inventory')
                    <button type="button" data-modal-open="restore-eq-show-{{ $equipment->pin }}" class="btn btn-primary btn-sm">
                        Restaurar
                    </button>
                @endcan
                @can('admin.purge-equipment')
                    <button type="button" data-modal-open="purge-eq-show-{{ $equipment->pin }}" class="btn btn-danger btn-sm">
                        Purgar permanentemente
                    </button>
                @endcan
            @endif
        </div>
    </div>

    <div class="space-y-8">
        <x-card>
            <x-slot:header>
                <h2 class="font-display text-lg font-bold text-ink">Dados da unidade</h2>
            </x-slot:header>
            <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
                <div><dt class="text-ink-muted">Especificação</dt><dd class="font-semibold">#{{ $equipment->cat_code }} — {{ $equipment->specification?->name }}</dd></div>
                <div><dt class="text-ink-muted">Tarifa diária</dt><dd class="font-semibold"><x-price :amount="$equipment->daily_price" /></dd></div>
                <div><dt class="text-ink-muted">Data de aquisição</dt><dd class="font-semibold">{{ $equipment->acquired_date?->format('d/m/Y') ?? '—' }}</dd></div>
                @if ($equipment->description)
                    <div class="sm:col-span-3">
                        <dt class="text-ink-muted">Descrição / notas da unidade</dt>
                        <dd class="mt-1 whitespace-pre-line break-words text-ink">{{ $equipment->description }}</dd>
                    </div>
                @endif
            </dl>
        </x-card>

        @include('partials.equipment-history')
    </div>

    @if (! $equipment->trashed())
        @can('admin.manage-inventory')
            <x-modal-confirm
                id="del-eq-show-{{ $equipment->pin }}"
                title="Descartar equipamento PIN #{{ $equipment->pin }}"
                message="Tem a certeza que pretende descartar {{ $equipment->name }}? A unidade deixará de estar disponível no catálogo, mas todo o histórico de alugueres e manutenção será preservado."
                :action="route('admin.equipment.destroy', $equipment)"
                method="DELETE"
                confirm-label="Descartar"
            />
        @endcan
    @else
        @can('admin.manage-inventory')
            <x-modal-confirm
                id="restore-eq-show-{{ $equipment->pin }}"
                title="Restaurar equipamento PIN #{{ $equipment->pin }}"
                message="Pretende restaurar {{ $equipment->name }}? A unidade voltará a ficar ativa e disponível para aluguer no catálogo."
                :action="route('admin.equipment.restore', $equipment)"
                method="POST"
                confirm-label="Restaurar"
                confirm-variant="primary"
            />
        @endcan

        @can('admin.purge-equipment')
            <x-modal-confirm
                id="purge-eq-show-{{ $equipment->pin }}"
                title="Purgar permanentemente PIN #{{ $equipment->pin }}"
                message="ATENÇÃO: Esta ação remove definitivamente {{ $equipment->name }} e elimina {{ $rentalHistory->count() }} associação(ões) de aluguer e {{ $statusHistory->count() }} registo(s) de estado. Não pode ser desfeita."
                :action="route('admin.equipment.purge', $equipment)"
                method="DELETE"
                confirm-label="Purgar permanentemente"
            />
        @endcan
    @endif
@endsection
