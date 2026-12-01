@extends('layouts.app')

@section('title', '404 — Página não encontrada')

@section('content')
    <x-card class="mx-auto max-w-lg border-t-4 border-t-brand-500 text-center">
        <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Erro 404</p>
        <h1 class="mt-2 font-display text-3xl font-bold text-ink">Página não encontrada</h1>
        <p class="mt-3 text-sm text-ink-muted">
            A página que procura não existe ou foi movida.
        </p>
        <div class="mt-6">
            <a href="{{ route('home') }}" class="btn btn-primary">
                Voltar à página inicial
            </a>
        </div>
    </x-card>
@endsection
