@php
    $isEdit = isset($adminUser);
    $isSelf = $isEdit && (int) $adminUser->id_admin === (int) auth('admin')->id();
@endphp

<div class="space-y-5">
    <div>
        <label for="adm-name" class="form-label">Nome <span class="text-status-overdue" aria-hidden="true">*</span></label>
        <input id="adm-name" name="name" type="text" value="{{ old('name', $adminUser->name ?? '') }}" required class="input mt-1.5 @error('name') input-error @enderror">
        @error('name')<p class="form-error">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="adm-email" class="form-label">E-mail <span class="text-status-overdue" aria-hidden="true">*</span></label>
        <input id="adm-email" name="email" type="email" value="{{ old('email', $adminUser->email ?? '') }}" required class="input mt-1.5 @error('email') input-error @enderror">
        @error('email')<p class="form-error">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="adm-perm" class="form-label">Nível de permissão <span class="text-status-overdue" aria-hidden="true">*</span></label>
        @if ($isSelf)
            <input type="hidden" name="permission" value="{{ $adminUser->permission->value }}">
            <select id="adm-perm" disabled class="input mt-1.5 cursor-not-allowed bg-accent-100 text-ink-muted">
                @foreach ($permissions as $perm)
                    <option value="{{ $perm->value }}" @selected($adminUser->permission->value === $perm->value)>
                        {{ $perm->label() }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-ink-muted">Não pode alterar o nível de permissão da sua própria conta.</p>
        @else
            <select id="adm-perm" name="permission" required class="input mt-1.5 @error('permission') input-error @enderror">
                @foreach ($permissions as $perm)
                    <option value="{{ $perm->value }}" @selected(old('permission', isset($adminUser) ? $adminUser->permission->value : 'partial') === $perm->value)>
                        {{ $perm->label() }}
                    </option>
                @endforeach
            </select>
        @endif
        @error('permission')<p class="form-error">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-1 gap-4 border-t border-stone-200 pt-5 sm:grid-cols-2">
        <div>
            <label for="adm-pass" class="form-label">{{ $isEdit ? 'Nova palavra-passe (opcional)' : 'Palavra-passe' }} @if (! $isEdit) <span class="text-status-overdue" aria-hidden="true">*</span> @endif</label>
            <input id="adm-pass" name="password" type="password" @required(! $isEdit) autocomplete="new-password" class="input mt-1.5 @error('password') input-error @enderror">
            @error('password')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="adm-pass-conf" class="form-label">Confirmar palavra-passe @if (! $isEdit) <span class="text-status-overdue" aria-hidden="true">*</span> @endif</label>
            <input id="adm-pass-conf" name="password_confirmation" type="password" @required(! $isEdit) autocomplete="new-password" class="input mt-1.5">
        </div>
    </div>
</div>
