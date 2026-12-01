@extends('layouts.app')
@section('title', 'Editar administrador — ' . $adminUser->name)
@section('content')
    <x-breadcrumbs :items="[['label' => 'Administração', 'href' => route('admin.dashboard')], ['label' => 'Administradores', 'href' => route('admin.admins.index')], ['label' => $adminUser->name]]" />
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-6 font-display text-3xl font-bold text-ink">Editar administrador</h1>
        <x-card>
            <form method="POST" action="{{ route('admin.admins.update', $adminUser) }}" class="space-y-6">
                @csrf
                @method('PUT')
                @include('admin.admins._form')
                <div class="flex justify-between border-t border-stone-200 pt-5">
                    <a href="{{ route('admin.admins.index') }}" class="btn btn-ghost">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar alterações</button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
