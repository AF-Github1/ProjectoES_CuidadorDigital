@extends('layouts.app')

@section('title', $specification->name . ' — Especificações')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Especificações', 'href' => route('admin.specifications.index')],
        ['label' => '#' . $specification->cat_code],
    ]" />
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 border-b border-stone-200 pb-4">
        <h1 class="font-display text-3xl font-bold text-ink">{{ $specification->name }} · {{ $specification->brand }}</h1>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.specifications.index') }}" class="btn btn-ghost btn-sm">← Voltar</a>
            @can('admin.manage-inventory')
                <a href="{{ route('admin.specifications.edit', $specification) }}" class="btn btn-primary btn-sm">Editar</a>
            @endcan
        </div>
    </div>
    <x-card>
        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
            <div><dt class="text-ink-muted">Código</dt><dd class="font-mono font-bold">#{{ $specification->cat_code }}</dd></div>
            <div><dt class="text-ink-muted">Peso</dt><dd class="font-semibold">{{ number_format((float) $specification->weight, 2, ',', '.') }} kg</dd></div>
            <div><dt class="text-ink-muted">Dimensões</dt><dd class="font-semibold">{{ $specification->dimension }}</dd></div>
            <div><dt class="text-ink-muted">Consumo</dt><dd class="font-semibold">{{ $specification->consumption_type }}</dd></div>
            <div><dt class="text-ink-muted">Tarifa diária</dt><dd class="font-semibold"><x-price :amount="$specification->time_price" /></dd></div>
            <div><dt class="text-ink-muted">Unidades associadas</dt><dd class="font-semibold">{{ $specification->equipment->count() }}</dd></div>
            @if ($specification->description)
                <div class="sm:col-span-3">
                    <dt class="text-ink-muted">Descrição técnica</dt>
                    <dd class="mt-1 whitespace-pre-line break-words text-ink">{{ $specification->description }}</dd>
                </div>
            @endif
        </dl>
    </x-card>
@endsection
