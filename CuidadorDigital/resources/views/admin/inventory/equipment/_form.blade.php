@php
    $isEdit = isset($equipment);
@endphp

<div class="space-y-5">
    @if (! $isEdit)
        <div>
            <label for="eq-pin" class="form-label">PIN (identificador único) <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="eq-pin" name="pin" type="number" min="1" value="{{ old('pin') }}" required class="input mt-1.5 font-mono @error('pin') input-error @enderror">
            @error('pin')<p class="form-error">{{ $message }}</p>@enderror
        </div>
    @else
        <div>
            <label class="form-label">PIN</label>
            <p class="mt-1.5 font-mono text-sm font-bold text-ink">#{{ $equipment->pin }}</p>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="eq-spec" class="form-label">Especificação (modelo) <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <select id="eq-spec" name="cat_code" required class="input mt-1.5 @error('cat_code') input-error @enderror">
                <option value="">— Selecione —</option>
                @foreach ($specifications as $spec)
                    <option value="{{ $spec->cat_code }}" @selected((string) old('cat_code', $equipment->cat_code ?? '') === (string) $spec->cat_code)>
                        #{{ $spec->cat_code }} — {{ $spec->name }} ({{ $spec->brand }})
                    </option>
                @endforeach
            </select>
            @error('cat_code')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="eq-cat" class="form-label">Categoria <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <select id="eq-cat" name="id_category" required class="input mt-1.5 @error('id_category') input-error @enderror">
                <option value="">— Selecione —</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id_category }}" @selected((string) old('id_category', $equipment->id_category ?? '') === (string) $cat->id_category)>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>
            @error('id_category')<p class="form-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="eq-loc" class="form-label">Armazém <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <select id="eq-loc" name="id_location" required class="input mt-1.5 @error('id_location') input-error @enderror">
                <option value="">— Selecione —</option>
                @foreach ($warehouses as $wh)
                    <option value="{{ $wh->id_location }}" @selected((string) old('id_location', $equipment->id_location ?? '') === (string) $wh->id_location)>
                        {{ $wh->name ?? $wh->address }}
                    </option>
                @endforeach
            </select>
            @error('id_location')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="eq-acquired" class="form-label">Data de aquisição <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="eq-acquired" name="acquired_date" type="date" value="{{ old('acquired_date', isset($equipment) ? $equipment->acquired_date?->toDateString() : today()->toDateString()) }}" required class="input mt-1.5 @error('acquired_date') input-error @enderror">
            @error('acquired_date')<p class="form-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="eq-desc" class="form-label">Descrição (opcional)</label>
        <textarea id="eq-desc" name="description" rows="3" class="input mt-1.5 @error('description') input-error @enderror">{{ old('description', $equipment->description ?? '') }}</textarea>
        @error('description')<p class="form-error">{{ $message }}</p>@enderror
    </div>
</div>
