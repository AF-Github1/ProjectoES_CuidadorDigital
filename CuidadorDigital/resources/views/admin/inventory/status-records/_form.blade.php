<div class="space-y-5">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="sr-pin" class="form-label">Equipamento <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <select id="sr-pin" name="pin" required class="input mt-1.5 @error('pin') input-error @enderror">
                <option value="">— Selecione —</option>
                @foreach ($equipmentList as $unit)
                    <option value="{{ $unit->pin }}" @selected((string) old('pin', $record->pin ?? '') === (string) $unit->pin)>
                        #{{ $unit->pin }} — {{ $unit->name }}
                    </option>
                @endforeach
            </select>
            @error('pin')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="sr-status" class="form-label">Tipo <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <select id="sr-status" name="status" required class="input mt-1.5 @error('status') input-error @enderror">
                @foreach ($statuses as $val => $label)
                    <option value="{{ $val }}" @selected(old('status', $record->status ?? 'manutenção') === $val)>{{ $label }}</option>
                @endforeach
            </select>
            @error('status')<p class="form-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="sr-start" class="form-label">Data de início <span class="text-status-overdue" aria-hidden="true">*</span></label>
            <input id="sr-start" name="start_date" type="datetime-local" value="{{ old('start_date', isset($record) ? $record->start_date?->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}" required class="input mt-1.5 @error('start_date') input-error @enderror">
            @error('start_date')<p class="form-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="sr-end" class="form-label">Data de fim (vazio = em curso)</label>
            <input id="sr-end" name="end_date" type="datetime-local" value="{{ old('end_date', isset($record) && $record->end_date ? $record->end_date->format('Y-m-d\TH:i') : '') }}" class="input mt-1.5 @error('end_date') input-error @enderror">
            @error('end_date')<p class="form-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="sr-reason" class="form-label">Motivo</label>
        <textarea id="sr-reason" name="reason" rows="3" class="input mt-1.5 @error('reason') input-error @enderror">{{ old('reason', $record->reason ?? '') }}</textarea>
        @error('reason')<p class="form-error">{{ $message }}</p>@enderror
    </div>
</div>
