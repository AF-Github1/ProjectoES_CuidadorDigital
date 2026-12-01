@extends('layouts.app')
@section('title', 'Nova indisponibilidade — Inventário')
@section('content')
    <x-breadcrumbs :items="[['label' => 'Administração', 'href' => route('admin.dashboard')], ['label' => 'Indisponibilidades', 'href' => route('admin.status-records.index')], ['label' => 'Nova']]" />
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-6 font-display text-3xl font-bold text-ink">Registar indisponibilidade</h1>
        <x-card>
            <form method="POST" action="{{ route('admin.status-records.store') }}" class="space-y-6">
                @csrf
                @include('admin.inventory.status-records._form')
                <div class="flex justify-between border-t border-stone-200 pt-5">
                    <a href="{{ route('admin.status-records.index') }}" class="btn btn-ghost">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Registar</button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
