@extends('layouts.app')
@section('title', ($location->name ?? 'Local') . ' — Locais')
@section('content')
    @php
        $locationTypeLabels = [
            'warehouse' => 'Armazém',
            'technician' => 'Base técnica',
            'worksite' => 'Obra (cliente)',
        ];
    @endphp
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Locais', 'href' => route('admin.locations.index')],
        ['label' => $location->name ?? '#' . $location->id_location],
    ]" />
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 border-b border-stone-200 pb-4">
        <h1 class="font-display text-3xl font-bold text-ink">{{ $location->name ?? $location->address }}</h1>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.locations.index') }}" class="btn btn-ghost btn-sm">← Voltar</a>
            @if ($location->type !== 'worksite')
                @can('admin.manage-inventory')
                    <a href="{{ route('admin.locations.edit', $location) }}" class="btn btn-primary btn-sm">Editar</a>
                @endcan
            @endif
        </div>
    </div>
    <x-card>
        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
            <div><dt class="text-ink-muted">Tipo</dt><dd class="font-semibold">{{ $locationTypeLabels[$location->type] ?? ucfirst($location->type) }}</dd></div>
            <div><dt class="text-ink-muted">Morada</dt><dd class="font-semibold">{{ $location->address }} {{ $location->postal_code }}</dd></div>
            <div><dt class="text-ink-muted">Coordenadas</dt><dd class="font-mono">{{ $location->latitude }}, {{ $location->longitude }}</dd></div>
            <div><dt class="text-ink-muted">Equipamentos no local</dt><dd class="font-semibold">{{ $location->equipment->count() }}</dd></div>
        </dl>
    </x-card>
@endsection
