@extends('layouts.app')
@section('title', 'Indisponibilidade #' . $record->id_status_record)
@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Indisponibilidades', 'href' => route('admin.status-records.index')],
        ['label' => '#' . $record->id_status_record],
    ]" />
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 border-b border-stone-200 pb-4">
        <h1 class="font-display text-3xl font-bold text-ink">Indisponibilidade #{{ $record->id_status_record }}</h1>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.status-records.index') }}" class="btn btn-ghost btn-sm">← Voltar</a>
            @can('admin.manage-inventory')
                <a href="{{ route('admin.status-records.edit', $record) }}" class="btn btn-primary btn-sm">Editar</a>
            @endcan
        </div>
    </div>
    <x-card>
        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
            <div><dt class="text-ink-muted">Equipamento</dt><dd class="font-semibold">{{ $record->equipment?->name }} (PIN #{{ $record->pin }})</dd></div>
            <div><dt class="text-ink-muted">Tipo</dt><dd><x-badge status="maintenance" :label="\App\Models\StatusRecord::STATUSES[$record->status] ?? ucfirst($record->status)" /></dd></div>
            <div><dt class="text-ink-muted">Início</dt><dd class="font-semibold">{{ $record->start_date?->format('d/m/Y H:i') }}</dd></div>
            <div><dt class="text-ink-muted">Fim</dt><dd class="font-semibold">{{ $record->end_date?->format('d/m/Y H:i') ?? 'Em curso' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-ink-muted">Motivo</dt><dd class="whitespace-pre-line break-words">{{ $record->reason ?? '—' }}</dd></div>
        </dl>
    </x-card>
@endsection
