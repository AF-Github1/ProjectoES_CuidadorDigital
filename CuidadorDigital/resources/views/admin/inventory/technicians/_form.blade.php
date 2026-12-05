@php $base = $technician->baseLocation ?? null; @endphp

<div class="space-y-5">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="sm:col-span-2">
            <label for="tech-name" class="form-label">Nome <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="tech-name" name="name" type="text" value="{{ old('name', $technician->name ?? '') }}" required class="input mt-1.5 @error('name') input-error @enderror">
            @error('name')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="tech-status" class="form-label">Estado <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <select id="tech-status" name="status" required class="input mt-1.5 @error('status') input-error @enderror">
                <option value="1" @selected((int) old('status', $technician->status ?? 1) === 1)>Disponível</option>
                <option value="0" @selected((int) old('status', $technician->status ?? 1) === 0)>Indisponível</option>
            </select>
            @error('status')<p class="form-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="tech-phone" class="form-label">Telefone <span class="text-status-overdue" aria-hidden="true">*</span></label>
        <input id="tech-phone" name="phone" type="tel" value="{{ old('phone', $technician->phone ?? '') }}" required class="input mt-1.5 @error('phone') input-error @enderror">
        @error('phone')<p class="form-error">{{ $message }}</p>@enderror
    </div>

    <div class="space-y-4 border-t border-stone-200 pt-5">
        <h2 class="font-display text-sm font-bold uppercase tracking-wider text-ink">Base técnica</h2>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="tech-base-name" class="form-label">Nome da base</label>
                <input id="tech-base-name" name="base_name" type="text" value="{{ old('base_name', $base->name ?? '') }}" class="input mt-1.5 @error('base_name') input-error @enderror">
                @error('base_name')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="tech-base-cp" class="form-label">Código postal</label>
                <input id="tech-base-cp" name="base_postal_code" type="text" value="{{ old('base_postal_code', $base->postal_code ?? '') }}" class="input mt-1.5 @error('base_postal_code') input-error @enderror">
                @error('base_postal_code')<p class="form-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="tech-base-addr" class="form-label">Morada da base <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="tech-base-addr" name="base_address" type="text" value="{{ old('base_address', $base->address ?? '') }}" required class="input mt-1.5 @error('base_address') input-error @enderror">
            @error('base_address')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="tech-mun" class="form-label">Concelho (define GPS)</label>
                <select id="tech-mun" name="municipality" class="input mt-1.5 @error('municipality') input-error @enderror">
                    <option value="">— Usar coordenadas —</option>
                    @foreach ($municipalities as $mun)
                        <option value="{{ $mun }}" @selected(old('municipality') === $mun)>{{ $mun }}</option>
                    @endforeach
                </select>
                @error('municipality')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="tech-lat" class="form-label">Latitude</label>
                <input id="tech-lat" name="latitude" type="number" step="0.0000001" value="{{ old('latitude', $base->latitude ?? '37.7412') }}" class="input mt-1.5 font-mono @error('latitude') input-error @enderror">
                @error('latitude')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="tech-lng" class="form-label">Longitude</label>
                <input id="tech-lng" name="longitude" type="number" step="0.0000001" value="{{ old('longitude', $base->longitude ?? '-25.6756') }}" class="input mt-1.5 font-mono @error('longitude') input-error @enderror">
                @error('longitude')<p class="form-error">{{ $message }}</p>@enderror
            </div>
        </div>
        <p class="text-xs text-ink-muted">Se selecionar um concelho, as coordenadas GPS da base são preenchidas automaticamente com o centro do concelho.</p>
    </div>
</div>
