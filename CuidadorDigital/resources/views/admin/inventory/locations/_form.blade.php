<div class="space-y-5">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="loc-name" class="form-label">Nome <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="loc-name" name="name" type="text" value="{{ old('name', $location->name ?? '') }}" required class="input mt-1.5 @error('name') input-error @enderror">
            @error('name')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="loc-type" class="form-label">Tipo <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <select id="loc-type" name="type" required class="input mt-1.5 @error('type') input-error @enderror">
                <option value="warehouse" @selected(old('type', $location->type ?? 'warehouse') === 'warehouse')>Armazém</option>
                <option value="technician" @selected(old('type', $location->type ?? '') === 'technician')>Base de técnico</option>
            </select>
            @error('type')<p class="form-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="sm:col-span-2">
            <label for="loc-address" class="form-label">Morada <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="loc-address" name="address" type="text" value="{{ old('address', $location->address ?? '') }}" required class="input mt-1.5 @error('address') input-error @enderror">
            @error('address')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="loc-cp" class="form-label">Código postal</label>
            <input id="loc-cp" name="postal_code" type="text" value="{{ old('postal_code', $location->postal_code ?? '') }}" class="input mt-1.5 @error('postal_code') input-error @enderror">
            @error('postal_code')<p class="form-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="loc-lat" class="form-label">Latitude <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="loc-lat" name="latitude" type="number" step="0.0000001" value="{{ old('latitude', $location->latitude ?? '37.7412') }}" required class="input mt-1.5 font-mono @error('latitude') input-error @enderror">
            @error('latitude')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="loc-lng" class="form-label">Longitude <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="loc-lng" name="longitude" type="number" step="0.0000001" value="{{ old('longitude', $location->longitude ?? '-25.6756') }}" required class="input mt-1.5 font-mono @error('longitude') input-error @enderror">
            @error('longitude')<p class="form-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="loc-tech" class="form-label">Técnico associado (apenas se tipo = base de técnico)</label>
        <select id="loc-tech" name="id_technician" class="input mt-1.5 @error('id_technician') input-error @enderror">
            <option value="">— Nenhum —</option>
            @foreach ($technicians as $tech)
                <option value="{{ $tech->id_technician }}" @selected((string) old('id_technician', $location->id_technician ?? '') === (string) $tech->id_technician)>
                    {{ $tech->name }} ({{ $tech->phone }})
                </option>
            @endforeach
        </select>
        @error('id_technician')<p class="form-error">{{ $message }}</p>@enderror
    </div>
</div>
