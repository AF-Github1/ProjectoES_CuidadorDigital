@php
    $dayLabels = [0 => 'Dom', 1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb'];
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

        @if ($medications->isEmpty())
            <x-empty-state
                title="Ainda não existem medicamentos no inventário"
                description="Adicione abaixo o primeiro medicamento (com horário opcional) ou abra o formulário completo de inventário."
            >
                <x-slot:action>
                    <a href="{{ route('inventory.create') }}" class="btn btn-outline">
                        Abrir formulário completo
                    </a>
                </x-slot:action>
            </x-empty-state>

            <!-- Inline Quick-Add Medication + Schedule (UC5 Zero-Meds Extension) -->
            <form method="POST" action="{{ route('inventory.store') }}" class="card space-y-4 p-6" novalidate>
                @csrf
                <h2 class="text-base font-bold text-ink">Adicionar primeiro medicamento rapidamente</h2>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="sm:col-span-2">
                        <label for="quick-med-name" class="form-label">Nome do medicamento</label>
                        <input id="quick-med-name" type="text" name="name" value="{{ old('name') }}" required placeholder="Ex: Ben-u-ron 1000 mg" class="input">
                        @error('name') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="quick-med-dosage" class="form-label">Dose</label>
                        <input id="quick-med-dosage" type="number" step="0.01" min="0.01" name="dosage_quantity" value="{{ old('dosage_quantity', '1') }}" required class="input tabular-nums">
                    </div>
                    <div>
                        <label for="quick-med-unit" class="form-label">Unidade</label>
                        <input id="quick-med-unit" type="text" name="unit_type" value="{{ old('unit_type', 'comprimidos') }}" required class="input">
                    </div>
                    <div>
                        <label for="quick-med-total" class="form-label">Stock atual</label>
                        <input id="quick-med-total" type="number" step="0.01" min="0" name="total_quantity" value="{{ old('total_quantity', '20') }}" required class="input tabular-nums">
                    </div>
                    <div>
                        <label for="quick-med-min" class="form-label">Stock mínimo</label>
                        <input id="quick-med-min" type="number" step="0.01" min="0" name="min_quantity" value="{{ old('min_quantity', '5') }}" required class="input tabular-nums">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="quick-med-times" class="form-label">Horários diários (ex: 08:30, 20:30)</label>
                        <input id="quick-med-times" type="text" name="times_to_take" value="{{ old('times_to_take', '08:30') }}" class="input tabular-nums">
                        @foreach ([0, 1, 2, 3, 4, 5, 6] as $d)
                            <input type="hidden" name="week_days[]" value="{{ $d }}">
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary">+ Adicionar medicamento e regime</button>
                </div>
            </form>
        @else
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
                    <span class="form-label">Medicamentos incluídos</span>
                    <div class="grid gap-2.5 sm:grid-cols-2">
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
        @endif
    </div>
</x-layouts.app>
