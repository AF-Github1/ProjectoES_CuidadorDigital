<div class="space-y-5">
    <div>
        <label for="cat-name" class="form-label">Nome <span class="text-status-overdue" aria-hidden="true">*</span></label>
        <input id="cat-name" name="name" type="text" value="{{ old('name', $category->name ?? '') }}" required class="input mt-1.5 @error('name') input-error @enderror">
        @error('name')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="cat-desc" class="form-label">Descrição</label>
        <textarea id="cat-desc" name="description" rows="3" class="input mt-1.5 @error('description') input-error @enderror">{{ old('description', $category->description ?? '') }}</textarea>
        @error('description')<p class="form-error">{{ $message }}</p>@enderror
    </div>
</div>
