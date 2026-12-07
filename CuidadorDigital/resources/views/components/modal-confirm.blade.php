@props([
    'id',
    'title' => 'Confirmar ação',
    'message' => 'Tem a certeza que pretende continuar? Esta ação poderá não ser reversível.',
    'action',
    'method' => 'DELETE',
    'confirmLabel' => 'Confirmar',
    'cancelLabel' => 'Cancelar',
    'confirmVariant' => 'danger',
    'ajaxPartial' => null,
])

@php
    $confirmClass = match ($confirmVariant) {
        'primary' => 'btn-primary',
        'warning' => 'btn-warning',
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
    class="fixed inset-0 z-50 hidden overflow-y-auto bg-ink/50 p-4 backdrop-blur-xs"
>
    <div class="flex min-h-full items-center justify-center" data-modal-backdrop>
        <div data-modal-dialog class="w-full max-w-md rounded-2xl border border-border-subtle bg-surface p-6 shadow-xl">
            <div class="flex items-start justify-between gap-4 border-b border-border-subtle pb-3">
                <h3 id="{{ $id }}-title" class="text-lg font-semibold text-ink">{{ $title }}</h3>
                <button
                    type="button"
                    data-modal-close
                    class="rounded-lg p-1 text-sm font-semibold text-ink-muted hover:bg-canvas hover:text-ink"
                    aria-label="Fechar"
                >
                    ✕
                </button>
            </div>

            <p class="mt-4 text-sm leading-relaxed text-ink-muted">{{ $message }}</p>

            <div class="mt-6 flex flex-wrap items-center justify-end gap-3">
                <button type="button" data-modal-close class="btn btn-ghost">{{ $cancelLabel }}</button>

                <form method="POST" action="{{ $action }}" data-submit-once @if ($ajaxPartial) data-ajax-partial="{{ $ajaxPartial }}" @endif>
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
