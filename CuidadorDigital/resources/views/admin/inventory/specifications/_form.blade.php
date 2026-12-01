@php $isEdit = isset($specification); @endphp

<div class="space-y-5">
    @if (! $isEdit)
        <div>
            <label for="spec-code" class="form-label">Código de catálogo (único) <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="spec-code" name="cat_code" type="number" min="1" value="{{ old('cat_code') }}" required class="input mt-1.5 font-mono @error('cat_code') input-error @enderror">
            @error('cat_code')<p class="form-error">{{ $message }}</p>@enderror
        </div>
    @else
        <div>
            <label class="form-label">Código de catálogo</label>
            <p class="mt-1.5 font-mono text-sm font-bold text-ink">#{{ $specification->cat_code }}</p>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="spec-name" class="form-label">Modelo <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="spec-name" name="name" type="text" value="{{ old('name', $specification->name ?? '') }}" required class="input mt-1.5 @error('name') input-error @enderror">
            @error('name')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="spec-brand" class="form-label">Marca <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="spec-brand" name="brand" type="text" value="{{ old('brand', $specification->brand ?? '') }}" required class="input mt-1.5 @error('brand') input-error @enderror">
            @error('brand')<p class="form-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div>
            <label for="spec-weight" class="form-label">Peso (kg) <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="spec-weight" name="weight" type="number" step="0.01" min="0" value="{{ old('weight', $specification->weight ?? '') }}" required class="input mt-1.5 @error('weight') input-error @enderror">
            @error('weight')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="spec-dim" class="form-label">Dimensões <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="spec-dim" name="dimension" type="text" value="{{ old('dimension', $specification->dimension ?? '') }}" required class="input mt-1.5 @error('dimension') input-error @enderror">
            @error('dimension')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="spec-cons" class="form-label">Consumo <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="spec-cons" name="consumption_type" type="text" value="{{ old('consumption_type', $specification->consumption_type ?? '') }}" required class="input mt-1.5 @error('consumption_type') input-error @enderror">
            @error('consumption_type')<p class="form-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="spec-price" class="form-label">Preço diário (€) <span class="text-status-overdue" aria-hidden="true">*</span></label>
        <input id="spec-price" name="time_price" type="number" step="0.01" min="0" value="{{ old('time_price', $specification->time_price ?? '') }}" required class="input mt-1.5 @error('time_price') input-error @enderror">
        @error('time_price')<p class="form-error">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="spec-desc" class="form-label">Descrição</label>
        <textarea id="spec-desc" name="description" rows="3" class="input mt-1.5 @error('description') input-error @enderror">{{ old('description', $specification->description ?? '') }}</textarea>
        @error('description')<p class="form-error">{{ $message }}</p>@enderror
    </div>
</div>
