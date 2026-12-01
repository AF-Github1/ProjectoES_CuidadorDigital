@extends('layouts.app')
@section('title', 'Novo técnico — Inventário')
@section('content')
    <x-breadcrumbs :items="[['label' => 'Administração', 'href' => route('admin.dashboard')], ['label' => 'Técnicos', 'href' => route('admin.technicians.index')], ['label' => 'Novo']]" />
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-6 font-display text-3xl font-bold text-ink">Novo técnico</h1>
        <x-card>
            <form method="POST" action="{{ route('admin.technicians.store') }}" class="space-y-6">
                @csrf
                @include('admin.inventory.technicians._form')
                <div class="flex justify-between border-t border-stone-200 pt-5">
                    <a href="{{ route('admin.technicians.index') }}" class="btn btn-ghost">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Criar técnico</button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
