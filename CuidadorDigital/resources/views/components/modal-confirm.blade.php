@props([
    'id',
    'title' => 'Confirmar ação',
    'message' => 'Tem a certeza que pretende continuar? Esta ação poderá não ser reversível.',
    'action',
    'method' => 'DELETE',
    'confirmLabel' => 'Confirmar',
    'cancelLabel' => 'Cancelar',
    'confirmVariant' => 'danger',
])

@php
    $confirmClass = match ($confirmVariant) {
        'primary' => 'btn-primary',
        'secondary' => 'btn-secondary',
        default => 'btn-danger',
    };
@endphp

<div
    id="{{ $id }}"
    data-modal
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
    aria-hidden="true"
    class="fixed inset-0 z-50 hidden overflow-y-auto bg-secondary/70 p-4"
>
    <div class="flex min-h-full items-center justify-center" data-modal-backdrop>
        <div data-modal-dialog class="w-full max-w-md border border-stone-300 bg-surface p-6 shadow-xl">
            <div class="flex items-start justify-between gap-4 border-b border-stone-200 pb-3">
                <h3 id="{{ $id }}-title" class="font-display text-lg font-bold text-ink">{{ $title }}</h3>
                <button type="button" data-modal-close class="text-sm font-bold text-ink-muted hover:text-ink" aria-label="Fechar">✕</button>
            </div>

            <p class="mt-4 text-sm text-ink-muted">{{ $message }}</p>

            <div class="mt-6 flex flex-wrap items-center justify-end gap-3">
                <button type="button" data-modal-close class="btn btn-ghost">{{ $cancelLabel }}</button>

                <form method="POST" action="{{ $action }}">
                    @csrf
                    @if (strtoupper($method) !== 'POST')
                        @method($method)
                    @endif
                    <button type="submit" class="btn {{ $confirmClass }}">{{ $confirmLabel }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
