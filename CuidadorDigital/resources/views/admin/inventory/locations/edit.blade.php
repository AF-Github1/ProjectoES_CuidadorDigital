@extends('layouts.app')
@section('title', 'Editar local — ' . ($location->name ?? $location->address))
@section('content')
    <x-breadcrumbs :items="[['label' => 'Administração', 'href' => route('admin.dashboard')], ['label' => 'Locais', 'href' => route('admin.locations.index')], ['label' => $location->name ?? 'Editar']]" />
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-6 font-display text-3xl font-bold text-ink">Editar local</h1>
        <x-card>
            <form method="POST" action="{{ route('admin.locations.update', $location) }}" class="space-y-6">
                @csrf
                @method('PUT')
                @include('admin.inventory.locations._form')
                <div class="flex justify-between border-t border-stone-200 pt-5">
                    <a href="{{ route('admin.locations.index') }}" class="btn btn-ghost">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar alterações</button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
