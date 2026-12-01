@extends('layouts.app')
@section('title', $category->name . ' — Categorias')
@section('content')
    <x-breadcrumbs :items="[['label' => 'Administração', 'href' => route('admin.dashboard')], ['label' => 'Categorias', 'href' => route('admin.categories.index')], ['label' => $category->name]]" />
    <div class="mb-6 flex items-center justify-between border-b border-stone-200 pb-4">
        <h1 class="font-display text-3xl font-bold text-ink">{{ $category->name }}</h1>
        @can('admin.manage-inventory')
            <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-primary btn-sm">Editar</a>
        @endcan
    </div>
    <x-card>
        <p class="text-sm text-ink-muted">{{ $category->description ?? 'Sem descrição.' }}</p>
        <p class="mt-4 text-sm font-semibold text-ink">Equipamentos associados: {{ $category->equipment->count() }}</p>
    </x-card>
@endsection
