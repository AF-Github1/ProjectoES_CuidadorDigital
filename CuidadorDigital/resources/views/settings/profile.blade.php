<x-layouts.app title="Perfil">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink">Perfil</h1>
            <p class="mt-1 text-sm text-ink-muted">Atualize os seus dados pessoais e a palavra-passe.</p>
        </div>

        <div class="card p-6">
            <h2 class="text-base font-semibold text-ink">Dados pessoais</h2>
            <form method="POST" action="{{ route('settings.profile.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="profile-name" class="form-label">Nome completo</label>
                    <input id="profile-name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="input">
                    @error('name') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="profile-email" class="form-label">Email</label>
                    <input id="profile-email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="input">
                    @error('email') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="profile-phone" class="form-label">Telefone</label>
                    <input id="profile-phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" class="input">
                    @error('phone') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn btn-primary">Guardar alterações</button>
            </form>
        </div>

        <div class="card p-6">
            <h2 class="text-base font-semibold text-ink">Alterar palavra-passe</h2>
            <form method="POST" action="{{ route('settings.password.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="current-password" class="form-label">Palavra-passe atual</label>
                    <input id="current-password" type="password" name="current_password" required class="input">
                    @error('current_password') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="new-password" class="form-label">Nova palavra-passe</label>
                    <input id="new-password" type="password" name="password" required class="input">
                    @error('password') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="confirm-new-password" class="form-label">Confirmar nova palavra-passe</label>
                    <input id="confirm-new-password" type="password" name="password_confirmation" required class="input">
                </div>

                <button type="submit" class="btn btn-primary">Atualizar palavra-passe</button>
            </form>
        </div>
    </div>
</x-layouts.app>
