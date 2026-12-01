@extends('layouts.app')

@section('title', 'Editar especificação #' . $specification->cat_code)

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Especificações', 'href' => route('admin.specifications.index')],
        ['label' => '#' . $specification->cat_code],
    ]" />
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-6 font-display text-3xl font-bold text-ink">Editar especificação #{{ $specification->cat_code }}</h1>
        <x-card>
            <form method="POST" action="{{ route('admin.specifications.update', $specification) }}" class="space-y-6">
                @csrf
                @method('PUT')
                @include('admin.inventory.specifications._form')
                <div class="flex justify-between border-t border-stone-200 pt-5">
                    <a href="{{ route('admin.specifications.index') }}" class="btn btn-ghost">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar alterações</button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
