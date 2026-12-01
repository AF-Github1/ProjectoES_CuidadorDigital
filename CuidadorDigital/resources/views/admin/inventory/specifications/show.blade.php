@extends('layouts.app')

@section('title', $specification->name . ' — Especificações')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Especificações', 'href' => route('admin.specifications.index')],
        ['label' => '#' . $specification->cat_code],
    ]" />
    <div class="mb-6 flex items-center justify-between border-b border-stone-200 pb-4">
        <h1 class="font-display text-3xl font-bold text-ink">{{ $specification->name }} · {{ $specification->brand }}</h1>
        @can('admin.manage-inventory')
            <a href="{{ route('admin.specifications.edit', $specification) }}" class="btn btn-primary btn-sm">Editar</a>
        @endcan
    </div>
    <x-card>
        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
            <div><dt class="text-ink-muted">Código</dt><dd class="font-mono font-bold">#{{ $specification->cat_code }}</dd></div>
            <div><dt class="text-ink-muted">Peso</dt><dd class="font-semibold">{{ number_format((float) $specification->weight, 2, ',', '.') }} kg</dd></div>
            <div><dt class="text-ink-muted">Dimensões</dt><dd class="font-semibold">{{ $specification->dimension }}</dd></div>
            <div><dt class="text-ink-muted">Consumo</dt><dd class="font-semibold">{{ $specification->consumption_type }}</dd></div>
            <div><dt class="text-ink-muted">Tarifa diária</dt><dd class="font-semibold"><x-price :amount="$specification->time_price" /></dd></div>
            <div><dt class="text-ink-muted">Unidades associadas</dt><dd class="font-semibold">{{ $specification->equipment->count() }}</dd></div>
        </dl>
    </x-card>
@endsection
