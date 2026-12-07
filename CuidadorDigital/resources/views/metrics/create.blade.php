<x-layouts.app title="Métricas monitorizadas">
    <div id="metrics-live-region" data-partial-region="metrics" class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">Métricas biométricas</h1>
                <p class="mt-0.5 text-sm text-ink-muted">{{ $nucleus->name }}</p>
            </div>

            <a href="{{ route('dashboard.index') }}" class="btn btn-outline">
                &larr; Voltar ao Dashboard
            </a>
        </div>

        <!-- Create Metric Config Form -->
        <form method="POST" action="{{ route('metrics.store') }}" data-submit-once data-ajax-partial="metrics" class="card space-y-5 p-6" novalidate>
            @csrf
            <div data-form-error class="hidden rounded-xl border border-danger-border bg-danger-bg px-3.5 py-2 text-xs font-medium text-danger"></div>
            <h2 class="text-base font-bold text-ink">Criar nova métrica</h2>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2">
                    <label for="metric-type" class="form-label">Tipo de biométrica</label>
                    <input
                        id="metric-type"
                        type="text"
                        name="metric_type"
                        value="{{ old('metric_type') }}"
                        required
                        placeholder="Ex: Oxigénio, Frequência Cardíaca, Glicemia"
                        class="input {{ $errors->has('metric_type') ? 'input-error' : '' }}"
                    >
                    @error('metric_type') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="metric-unit" class="form-label">Unidade</label>
                    <input
                        id="metric-unit"
                        type="text"
                        name="unit"
                        value="{{ old('unit') }}"
                        required
                        placeholder="%, bpm, mg/dL"
                        class="input {{ $errors->has('unit') ? 'input-error' : '' }}"
                    >
                    @error('unit') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="metric-min" class="form-label">Limite mínimo</label>
                    <input
                        id="metric-min"
                        type="number"
                        step="0.01"
                        name="min_limit"
                        value="{{ old('min_limit') }}"
                        required
                        class="input tabular-nums {{ $errors->has('min_limit') ? 'input-error' : '' }}"
                    >
                    @error('min_limit') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="metric-max" class="form-label">Limite máximo</label>
                    <input
                        id="metric-max"
                        type="number"
                        step="0.01"
                        name="max_limit"
                        value="{{ old('max_limit') }}"
                        required
                        class="input tabular-nums {{ $errors->has('max_limit') ? 'input-error' : '' }}"
                    >
                    @error('max_limit') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="metric-webhook" class="form-label">Fonte de dados (Webhook opcional)</label>
                    <input
                        id="metric-webhook"
                        type="url"
                        name="webhook_source"
                        value="{{ old('webhook_source') }}"
                        placeholder="https://dispositivo.exemplo.pt/webhook"
                        class="input {{ $errors->has('webhook_source') ? 'input-error' : '' }}"
                    >
                    @error('webhook_source') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn btn-primary">Guardar métrica</button>
            </div>
        </form>

        <!-- Existing Configured Metrics -->
        <section class="card p-6">
            <h2 class="text-base font-bold text-ink">Métricas configuradas</h2>

            @if ($configs->isEmpty())
                <p class="mt-3 text-sm text-ink-muted">Ainda não existem métricas configuradas neste núcleo.</p>
            @else
                <div class="mt-4 divide-y divide-border-subtle">
                    @foreach ($configs as $config)
                        <div class="flex flex-col gap-3 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div class="flex items-center gap-2">
                                    <p class="font-semibold text-ink">{{ $config->metric_type }}</p>
                                    @if (! $config->is_active)
                                        <span class="rounded-full bg-canvas px-2 py-0.5 text-[11px] font-semibold text-ink-muted">Inativa</span>
                                    @endif
                                </div>
                                <p class="text-xs text-ink-muted tabular-nums">
                                    Intervalo normal: {{ $config->min_limit }} – {{ $config->max_limit }} {{ $config->unit }}
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    data-modal-open="edit-metric-{{ $config->id }}"
                                    class="btn btn-outline btn-sm"
                                >
                                    Editar
                                </button>

                                <button
                                    type="button"
                                    data-modal-open="delete-metric-{{ $config->id }}"
                                    class="btn btn-sm border-danger/30 bg-surface text-danger hover:bg-danger-bg"
                                >
                                    Remover
                                </button>
                            </div>

                            <!-- Edit Metric Modal -->
                            <div
                                id="edit-metric-{{ $config->id }}"
                                data-modal
                                role="dialog"
                                aria-modal="true"
                                aria-labelledby="edit-metric-{{ $config->id }}-title"
                                aria-hidden="true"
                                class="fixed inset-0 z-50 hidden overflow-y-auto bg-ink/50 p-4 backdrop-blur-xs"
                            >
                                <div class="flex min-h-full items-center justify-center" data-modal-backdrop>
                                    <div data-modal-dialog class="w-full max-w-md rounded-2xl border border-border-subtle bg-surface p-6 shadow-xl">
                                        <div class="flex items-start justify-between gap-4 border-b border-border-subtle pb-3">
                                            <h3 id="edit-metric-{{ $config->id }}-title" class="text-lg font-semibold text-ink">
                                                Editar métrica — {{ $config->metric_type }}
                                            </h3>
                                            <button type="button" data-modal-close class="rounded-lg p-1 text-sm font-semibold text-ink-muted hover:text-ink" aria-label="Fechar">✕</button>
                                        </div>

                                        <form method="POST" action="{{ route('metrics.update', $config) }}" data-ajax-partial="metrics" class="mt-4 space-y-4">
                                            @csrf
                                            @method('PATCH')
                                            <div data-form-error class="hidden rounded-xl border border-danger-border bg-danger-bg px-3.5 py-2 text-xs font-medium text-danger"></div>

                                            <div>
                                                <label for="edit-metric-type-{{ $config->id }}" class="form-label">Tipo de biométrica</label>
                                                <input id="edit-metric-type-{{ $config->id }}" type="text" name="metric_type" value="{{ $config->metric_type }}" required class="input">
                                            </div>

                                            <div class="grid grid-cols-3 gap-3">
                                                <div>
                                                    <label for="edit-metric-unit-{{ $config->id }}" class="form-label">Unidade</label>
                                                    <input id="edit-metric-unit-{{ $config->id }}" type="text" name="unit" value="{{ $config->unit }}" required class="input">
                                                </div>
                                                <div>
                                                    <label for="edit-metric-min-{{ $config->id }}" class="form-label">Mínimo</label>
                                                    <input id="edit-metric-min-{{ $config->id }}" type="number" step="0.01" name="min_limit" value="{{ $config->min_limit }}" required class="input tabular-nums">
                                                </div>
                                                <div>
                                                    <label for="edit-metric-max-{{ $config->id }}" class="form-label">Máximo</label>
                                                    <input id="edit-metric-max-{{ $config->id }}" type="number" step="0.01" name="max_limit" value="{{ $config->max_limit }}" required class="input tabular-nums">
                                                </div>
                                            </div>

                                            <div>
                                                <label for="edit-metric-webhook-{{ $config->id }}" class="form-label">Webhook (opcional)</label>
                                                <input id="edit-metric-webhook-{{ $config->id }}" type="url" name="webhook_source" value="{{ $config->webhook_source }}" class="input">
                                            </div>

                                            <label class="inline-flex items-center gap-2 text-sm font-medium text-ink">
                                                <input type="hidden" name="is_active" value="0">
                                                <input type="checkbox" name="is_active" value="1" @checked($config->is_active) class="h-4 w-4 rounded border-border text-brand focus:ring-brand">
                                                <span>Métrica ativa</span>
                                            </label>

                                            <div class="flex justify-end gap-3 pt-2">
                                                <button type="button" data-modal-close class="btn btn-ghost">Cancelar</button>
                                                <button type="submit" class="btn btn-primary">Guardar alterações</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <x-modal-confirm
                                :id="'delete-metric-' . $config->id"
                                title="Remover métrica"
                                :message="'Tem a certeza que pretende remover ' . $config->metric_type . ' e todo o histórico de leituras associado?'"
                                :action="route('metrics.destroy', $config)"
                                method="DELETE"
                                confirm-label="Remover"
                                ajax-partial="metrics"
                            />
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        @can('manageConfig', $nucleus)
            <section class="card p-6">
                <h2 class="text-base font-bold text-ink">Token de dispositivo IoT</h2>
                <p class="mt-1 text-xs text-ink-muted">
                    Utilize este cabeçalho <code class="rounded bg-canvas px-1.5 py-0.5 font-mono text-ink">X-Device-Token</code> para enviar leituras biométricas e localização do dispositivo do utente.
                </p>
                <div class="mt-3 rounded-xl border border-border-subtle bg-canvas px-4 py-3 font-mono text-xs break-all text-ink">
                    {{ $nucleus->device_api_token }}
                </div>
            </section>
        @endcan
    </div>
</x-layouts.app>
