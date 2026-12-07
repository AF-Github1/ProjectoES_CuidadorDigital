@php
    $dayLabels = [0 => 'Dom', 1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb'];
    $unitOptions = ['comprimidos', 'cápsulas', 'saquetas', 'unidades', 'ml', 'gotas', 'xarope', 'colírio', 'creme', 'pomada', 'gel', 'suspensão', 'spray', 'ampolas'];
    $packageTypes = ['caixa', 'frasco', 'bisnaga', 'conta-gotas', 'blister', 'embalagem', 'spray', 'ampolas'];
    $oldWeekDays = array_map('intval', old('week_days', [0, 1, 2, 3, 4, 5, 6]));
    $oldMedIds = array_map('intval', old('medication_ids', []));
@endphp

<x-layouts.app title="Novo regime">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">Novo regime</h1>
                <p class="mt-0.5 text-sm text-ink-muted">{{ $nucleus->name }}</p>
            </div>

            <a href="{{ route('inventory.index', ['tab' => 'regimes']) }}" class="btn btn-outline">
                &larr; Voltar aos regimes
            </a>
        </div>

        <form method="POST" action="{{ route('schedules.store') }}" class="card space-y-6 p-6" novalidate>
            @csrf

            <div>
                <label for="schedule-label" class="form-label">Nome do regime (opcional)</label>
                <input
                    id="schedule-label"
                    type="text"
                    name="label"
                    value="{{ old('label') }}"
                    placeholder="Ex: Medicação da manhã"
                    class="input {{ $errors->has('label') ? 'input-error' : '' }}"
                >
                @error('label') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <span class="form-label mb-0">Medicamentos incluídos</span>
                    <button
                        type="button"
                        data-modal-open="schedule-quick-add-med-modal"
                        class="btn btn-outline btn-sm"
                    >
                        + Novo medicamento
                    </button>
                </div>

                <p
                    data-schedule-meds-empty
                    class="{{ $medications->isEmpty() ? '' : 'hidden' }} mb-3 rounded-xl border border-dashed border-border bg-canvas px-4 py-3 text-sm text-ink-muted"
                >
                    Ainda não existem medicamentos no inventário. Clique em <strong class="text-ink">+ Novo medicamento</strong> para registar um imediatamente sem perder o contexto deste regime.
                </p>

                <div data-schedule-meds-grid class="grid gap-2.5 sm:grid-cols-2">
                    @foreach ($medications as $medication)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-border-subtle p-3 hover:bg-canvas">
                            <input
                                type="checkbox"
                                name="medication_ids[]"
                                value="{{ $medication->id }}"
                                @checked(in_array($medication->id, $oldMedIds, true))
                                class="h-4 w-4 rounded border-border text-brand focus:ring-brand"
                            >
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-ink">{{ $medication->name }}</span>
                                <span class="block text-xs text-ink-muted">Dose padrão: {{ $medication->dosage_quantity }} {{ $medication->unit_type }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('medication_ids') <p class="form-error">{{ $message }}</p> @enderror
                @error('medication_ids.*') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <span class="form-label">Dias da semana</span>
                <div class="flex flex-wrap gap-2">
                    @foreach ($dayLabels as $dayIndex => $dayLabel)
                        <label class="cursor-pointer">
                            <input
                                type="checkbox"
                                name="week_days[]"
                                value="{{ $dayIndex }}"
                                class="peer sr-only"
                                @checked(in_array($dayIndex, $oldWeekDays, true))
                            >
                            <span class="inline-flex min-h-[38px] items-center rounded-full border border-border px-3.5 py-1.5 text-xs font-semibold text-ink-muted transition-colors peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white">
                                {{ $dayLabel }}
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('week_days') <p class="form-error">{{ $message }}</p> @enderror
                @error('week_days.*') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="schedule-times" class="form-label">Horários (HH:MM, separados por vírgula)</label>
                    <input
                        id="schedule-times"
                        type="text"
                        name="times_to_take"
                        value="{{ is_array(old('times_to_take')) ? implode(', ', old('times_to_take')) : old('times_to_take', '08:30') }}"
                        required
                        class="input tabular-nums {{ $errors->has('times_to_take') || $errors->has('times_to_take.*') ? 'input-error' : '' }}"
                    >
                    @error('times_to_take') <p class="form-error">{{ $message }}</p> @enderror
                    @error('times_to_take.*') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="schedule-start" class="form-label">Data de início</label>
                    <input
                        id="schedule-start"
                        type="date"
                        name="start_date"
                        value="{{ old('start_date', now()->toDateString()) }}"
                        min="{{ now()->toDateString() }}"
                        required
                        class="input {{ $errors->has('start_date') ? 'input-error' : '' }}"
                    >
                    @error('start_date') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="schedule-end" class="form-label">Data de fim (opcional)</label>
                    <input
                        id="schedule-end"
                        type="date"
                        name="end_date"
                        value="{{ old('end_date') }}"
                        class="input {{ $errors->has('end_date') ? 'input-error' : '' }}"
                    >
                    @error('end_date') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-border-subtle pt-5">
                <a href="{{ route('inventory.index', ['tab' => 'regimes']) }}" class="btn btn-outline">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar regime</button>
            </div>
        </form>
    </div>

    <!-- Instant Add-Medication Modal (preserves schedule form context without reloading) -->
    <div
        id="schedule-quick-add-med-modal"
        data-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="schedule-quick-add-med-title"
        aria-hidden="true"
        class="fixed inset-0 z-50 hidden overflow-y-auto bg-ink/50 p-4 backdrop-blur-xs"
    >
        <div class="flex min-h-full items-center justify-center" data-modal-backdrop>
            <div data-modal-dialog class="w-full max-w-lg rounded-2xl border border-border-subtle bg-surface p-6 shadow-xl">
                <div class="flex items-start justify-between gap-4 border-b border-border-subtle pb-3">
                    <div>
                        <h3 id="schedule-quick-add-med-title" class="text-lg font-semibold text-ink">
                            Adicionar medicamento ao inventário
                        </h3>
                        <p class="mt-0.5 text-xs text-ink-muted">
                            A embalagem entra como Por abrir e será aberta automaticamente quando este regime começar.
                        </p>
                    </div>
                    <button type="button" data-modal-close class="rounded-lg p-1 text-sm font-semibold text-ink-muted hover:text-ink" aria-label="Fechar">✕</button>
                </div>

                <form
                    method="POST"
                    action="{{ route('inventory.store') }}"
                    data-schedule-quick-med-form
                    class="mt-4 space-y-4"
                >
                    @csrf

                    <div data-form-error class="hidden rounded-xl border border-danger-border bg-danger-bg px-3.5 py-2.5 text-xs font-medium text-danger"></div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="sched-quick-med-name" class="form-label">Nome do medicamento</label>
                            <input id="sched-quick-med-name" type="text" name="name" required placeholder="Ex: Ben-u-ron 1000 mg" class="input">
                        </div>

                        <div>
                            <label for="sched-quick-med-unit" class="form-label">Tipo de unidade</label>
                            <select id="sched-quick-med-unit" name="unit_type" required class="input">
                                @foreach ($unitOptions as $unit)
                                    <option value="{{ $unit }}">{{ ucfirst($unit) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="sched-quick-med-pkg-type" class="form-label">Tipo de embalagem</label>
                            <select id="sched-quick-med-pkg-type" name="package_type" class="input">
                                @foreach ($packageTypes as $pkgType)
                                    <option value="{{ $pkgType }}">{{ ucfirst($pkgType) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="sched-quick-med-dosage" class="form-label">Dose por toma</label>
                            <input id="sched-quick-med-dosage" type="number" step="0.01" min="0.01" name="dosage_quantity" value="1" required class="input tabular-nums">
                        </div>

                        <div>
                            <label for="sched-quick-med-count" class="form-label">N.º de embalagens</label>
                            <input id="sched-quick-med-count" type="number" min="1" max="50" name="package_count" value="1" required class="input tabular-nums">
                        </div>

                        <div>
                            <label for="sched-quick-med-qty" class="form-label">Quantidade por embalagem</label>
                            <input id="sched-quick-med-qty" type="number" step="0.01" min="0" name="quantity_per_package" value="20" required class="input tabular-nums">
                        </div>

                        <div>
                            <label for="sched-quick-med-min" class="form-label">Stock mínimo</label>
                            <input id="sched-quick-med-min" type="number" step="0.01" min="0" name="min_quantity" value="5" required class="input tabular-nums">
                        </div>

                        <div>
                            <label for="sched-quick-med-expiry" class="form-label">Validade (opcional)</label>
                            <input id="sched-quick-med-expiry" type="date" name="expiry_date" class="input">
                        </div>

                        <div>
                            <label for="sched-quick-med-desc" class="form-label">Descrição / notas (opcional)</label>
                            <input id="sched-quick-med-desc" type="text" name="description" maxlength="255" placeholder="Ex: Após refeição" class="input">
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 border-t border-border-subtle pt-3">
                        <button type="button" data-modal-close class="btn btn-ghost">Cancelar</button>
                        <button type="submit" class="btn btn-primary">+ Adicionar à lista</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
