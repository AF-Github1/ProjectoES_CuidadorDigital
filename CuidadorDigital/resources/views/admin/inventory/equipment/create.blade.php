@extends('layouts.app')

@section('title', 'Novo equipamento — Inventário')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Equipamentos', 'href' => route('admin.equipment.index')],
        ['label' => 'Novo'],
    ]" />

    <div class="mx-auto max-w-2xl">
        <h1 class="mb-6 font-display text-3xl font-bold text-ink">Novo equipamento</h1>
        <x-card>
            <form method="POST" action="{{ route('admin.equipment.store') }}" class="space-y-6">
                @csrf
                @include('admin.inventory.equipment._form')
                <div class="flex justify-between border-t border-stone-200 pt-5">
                    <a href="{{ route('admin.equipment.index') }}" class="btn btn-ghost">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Criar equipamento</button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
