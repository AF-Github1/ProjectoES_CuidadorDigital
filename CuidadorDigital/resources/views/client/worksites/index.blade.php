@extends('layouts.app')

@section('title', 'As minhas obras — Alugueres Construção Civil Lda.')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Painel do cliente', 'href' => route('client.dashboard')],
        ['label' => 'As minhas obras'],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Locais de entrega</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
                As minhas obras
            </h1>
        </div>

        <a href="{{ route('client.worksites.create') }}" class="btn btn-primary">
            + Nova obra
        </a>
    </div>

    @if ($worksites->isEmpty())
        <x-empty-state
            title="Ainda não tem obras registadas"
            description="Guarde os locais das suas obras para calcular automaticamente o custo de entrega durante o checkout."
        >
            <x-slot:action>
                <a href="{{ route('client.worksites.create') }}" class="btn btn-primary">
                    Adicionar primeira obra
                </a>
            </x-slot:action>
        </x-empty-state>
    @else
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($worksites as $worksite)
                @php
                    $inUseCount = (int) ($activeRentalCounts[$worksite->id_location] ?? 0);
                @endphp
                <article class="card flex flex-col justify-between p-5">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="font-display text-lg font-bold text-ink">
                                {{ $worksite->name }}
                            </h2>
                            @if ($inUseCount > 0)
                                <x-badge status="active" :label="$inUseCount . ' em curso'" />
                            @endif
                        </div>

                        <p class="mt-2 text-sm text-ink-muted">{{ $worksite->address }}</p>

                        @if ($worksite->postal_code)
                            <p class="mt-1 font-mono text-xs text-ink-muted">
                                CP: {{ $worksite->postal_code }}
                            </p>
                        @endif

                        <p class="mt-2 font-mono text-[11px] text-ink-muted">
                            GPS: {{ number_format((float) $worksite->latitude, 4, ',', '.') }}, {{ number_format((float) $worksite->longitude, 4, ',', '.') }}
                        </p>
                    </div>

                    <div class="mt-5 flex items-center justify-between gap-2 border-t border-stone-200 pt-4">
                        <a href="{{ route('client.worksites.edit', $worksite) }}" class="btn btn-secondary btn-sm">
                            Editar
                        </a>

                        <button
                            type="button"
                            data-modal-open="delete-worksite-modal-{{ $worksite->id_location }}"
                            class="btn btn-ghost btn-sm"
                        >
                            Eliminar
                        </button>
                    </div>
                </article>

                <x-modal-confirm
                    :id="'delete-worksite-modal-' . $worksite->id_location"
                    title="Eliminar obra"
                    :message="'Tem a certeza que pretende eliminar a obra &quot;' . $worksite->name . '&quot;? Esta ação não pode ser revertida.'"
                    :action="route('client.worksites.destroy', $worksite)"
                    method="DELETE"
                    confirm-label="Eliminar obra"
                />
            @endforeach
        </div>
    @endif
@endsection
