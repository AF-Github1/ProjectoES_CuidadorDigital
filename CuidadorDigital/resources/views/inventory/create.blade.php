@php
    $dayLabels = [0 => 'Dom', 1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb'];
    $unitOptions = ['comprimidos', 'cápsulas', 'saquetas', 'unidades', 'ml', 'gotas', 'xarope', 'colírio', 'creme', 'pomada', 'gel', 'suspensão', 'spray', 'ampolas'];
    $packageTypes = ['caixa', 'frasco', 'bisnaga', 'conta-gotas', 'blister', 'embalagem', 'spray', 'ampolas'];
    $selectedUnit = old('unit_type', 'comprimidos');
    $selectedPackageType = old('package_type', 'caixa');
    $oldWeekDays = $errors->any()
        ? array_map('intval', old('week_days') ?? [])
        : array_map('intval', old('week_days', [0, 1, 2, 3, 4, 5, 6]));
@endphp

<x-layouts.app title="Adicionar medicamento">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">Adicionar medicamento</h1>
                <p class="mt-0.5 text-sm text-ink-muted">{{ $nucleus->name }}</p>
            </div>

            <a href="{{ route('inventory.index') }}" class="btn btn-outline">
                &larr; Voltar ao inventário
            </a>
        </div>

        <form method="POST" action="{{ route('inventory.store') }}" class="card space-y-6 p-6" novalidate>
            @csrf

            <div class="rounded-xl border border-brand/25 bg-brand-soft/50 px-4 py-3 text-xs leading-relaxed text-ink">
                <strong class="font-semibold text-brand">Abertura automática pelo sistema:</strong>
                as embalagens adicionadas entram como <strong>Por abrir</strong>. A embalagem mais recente é aberta automaticamente quando o regime de toma começa, e quando esvazia o sistema passa automaticamente à embalagem seguinte em fila.
                Alertas após abertura: <strong>1 ano</strong> para comprimidos/sólidos · <strong>3 meses</strong> para líquidos, xaropes, cremes, pomadas e colírios.
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="med-name" class="form-label">Nome do medicamento</label>
                    <input
                        id="med-name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        placeholder="Ex: Ben-u-ron 1000 mg"
                        class="input {{ $errors->has('name') ? 'input-error' : '' }}"
                    >
                    @error('name') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="med-unit" class="form-label">Tipo de unidade</label>
                    <select
                        id="med-unit"
                        name="unit_type"
                        required
                        class="input {{ $errors->has('unit_type') ? 'input-error' : '' }}"
                    >
                        @foreach ($unitOptions as $unit)
                            <option value="{{ $unit }}" @selected($selectedUnit === $unit)>{{ ucfirst($unit) }}</option>
                        @endforeach
                    </select>
                    @error('unit_type') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="med-dosage" class="form-label">Dose por toma</label>
                    <input
                        id="med-dosage"
                        type="number"
                        step="0.01"
                        min="0.01"
                        name="dosage_quantity"
                        value="{{ old('dosage_quantity', '1') }}"
                        required
                        class="input tabular-nums {{ $errors->has('dosage_quantity') ? 'input-error' : '' }}"
                    >
                    @error('dosage_quantity') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="med-min" class="form-label">Quantidade mínima (alerta stock baixo)</label>
                    <input
                        id="med-min"
                        type="number"
                        step="0.01"
                        min="0"
                        name="min_quantity"
                        value="{{ old('min_quantity', '5') }}"
                        required
                        class="input tabular-nums {{ $errors->has('min_quantity') ? 'input-error' : '' }}"
                    >
                    @error('min_quantity') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="med-expiry" class="form-label">Validade das embalagens</label>
                    <input
                        id="med-expiry"
                        type="date"
                        name="expiry_date"
                        value="{{ old('expiry_date') }}"
                        class="input {{ $errors->has('expiry_date') ? 'input-error' : '' }}"
                    >
                    @error('expiry_date') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <!-- Physical Package Instances -->
            <div class="space-y-4 border-t border-border-subtle pt-5">
                <div>
                    <h2 class="text-base font-semibold text-ink">Embalagens / instâncias físicas incluídas</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">Defina as caixas, frascos ou bisnagas que está a registar no stock.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="med-pkg-type" class="form-label">Tipo de embalagem</label>
                        <select id="med-pkg-type" name="package_type" class="input {{ $errors->has('package_type') ? 'input-error' : '' }}">
                            @foreach ($packageTypes as $pkgType)
                                <option value="{{ $pkgType }}" @selected($selectedPackageType === $pkgType)>{{ ucfirst($pkgType) }}</option>
                            @endforeach
                        </select>
                        @error('package_type') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="med-pkg-count" class="form-label">N.º de embalagens</label>
                        <input
                            id="med-pkg-count"
                            type="number"
                            min="1"
                            max="50"
                            name="package_count"
                            value="{{ old('package_count', '1') }}"
                            required
                            class="input tabular-nums {{ $errors->has('package_count') ? 'input-error' : '' }}"
                        >
                        @error('package_count') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="med-pkg-qty" class="form-label">Quantidade por embalagem</label>
                        <input
                            id="med-pkg-qty"
                            type="number"
                            step="0.01"
                            min="0"
                            name="quantity_per_package"
                            value="{{ old('quantity_per_package', old('total_quantity', '20')) }}"
                            required
                            class="input tabular-nums {{ $errors->has('quantity_per_package') || $errors->has('total_quantity') ? 'input-error' : '' }}"
                        >
                        @error('quantity_per_package') <p class="form-error">{{ $message }}</p> @enderror
                        @error('total_quantity') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="med-description" class="form-label">Descrição / notas (opcional)</label>
                    <input
                        id="med-description"
                        type="text"
                        name="description"
                        value="{{ old('description') }}"
                        placeholder="Ex: Tomar após o pequeno-almoço"
                        class="input {{ $errors->has('description') ? 'input-error' : '' }}"
                    >
                    @error('description') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <!-- Optional Inline Schedule -->
            <div class="space-y-4 border-t border-border-subtle pt-5">
                <div>
                    <h2 class="text-base font-semibold text-ink">Horário de toma (opcional)</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">Preencha os horários para criar automaticamente um regime (a embalagem mais recente será aberta quando o regime começar).</p>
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

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="med-times" class="form-label">Horários (ex: 08:30, 20:30)</label>
                        <input
                            id="med-times"
                            type="text"
                            name="times_to_take"
                            value="{{ is_array(old('times_to_take')) ? implode(', ', old('times_to_take')) : old('times_to_take') }}"
                            placeholder="08:30"
                            class="input tabular-nums {{ $errors->has('times_to_take') || $errors->has('times_to_take.*') ? 'input-error' : '' }}"
                        >
                        @error('times_to_take') <p class="form-error">{{ $message }}</p> @enderror
                        @error('times_to_take.*') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="med-start-date" class="form-label">Data de início</label>
                        <input
                            id="med-start-date"
                            type="date"
                            name="start_date"
                            value="{{ old('start_date', now()->toDateString()) }}"
                            min="{{ now()->toDateString() }}"
                            class="input {{ $errors->has('start_date') ? 'input-error' : '' }}"
                        >
                        @error('start_date') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-border-subtle pt-5">
                <a href="{{ route('inventory.index') }}" class="btn btn-outline">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar medicamento</button>
            </div>
        </form>
    </div>
</x-layouts.app>
