<x-layouts.app title="Administração de conta (Super Admin)">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="inline-flex items-center rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-semibold text-brand">
                    Super Administrador
                </span>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-ink">Gestão da conta do utente e núcleo</h1>
                <p class="mt-0.5 text-sm text-ink-muted">
                    Configure todos os dados de conta, saúde, permissões e parâmetros de notificação de {{ $nucleus->name }}.
                </p>
            </div>

            <a href="{{ route('settings.index') }}" class="btn btn-outline btn-sm">
                &larr; Voltar às Definições
            </a>
        </div>

        <form method="POST" action="{{ route('settings.patient-account.update') }}" class="space-y-6" novalidate>
            @csrf
            @method('PATCH')

            <!-- Patient Profile & Health Info -->
            <section class="card space-y-5 p-6">
                <div class="border-b border-border-subtle pb-3">
                    <h2 class="text-base font-bold text-ink">Dados da conta do utente</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">
                        Utentes com acesso básico não gerem definições; todas as alterações podem ser efetuadas aqui pelo Super Administrador.
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="sa-patient-name" class="form-label">Nome completo do utente</label>
                        <input
                            id="sa-patient-name"
                            type="text"
                            name="name"
                            value="{{ old('name', $patient?->name) }}"
                            required
                            class="input {{ $errors->has('name') ? 'input-error' : '' }}"
                        >
                        @error('name') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="sa-patient-email" class="form-label">Email de acesso</label>
                        <input
                            id="sa-patient-email"
                            type="email"
                            name="email"
                            value="{{ old('email', $patient?->email) }}"
                            required
                            class="input {{ $errors->has('email') ? 'input-error' : '' }}"
                        >
                        @error('email') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="sa-patient-phone" class="form-label">Telefone</label>
                        <input
                            id="sa-patient-phone"
                            type="tel"
                            name="phone"
                            value="{{ old('phone', $patient?->phone) }}"
                            required
                            class="input {{ $errors->has('phone') ? 'input-error' : '' }}"
                        >
                        @error('phone') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="sa-patient-birth" class="form-label">Data de nascimento (opcional)</label>
                        <input
                            id="sa-patient-birth"
                            type="date"
                            name="birth_date"
                            max="{{ now()->subDay()->toDateString() }}"
                            value="{{ old('birth_date', $patient?->birth_date?->toDateString()) }}"
                            class="input {{ $errors->has('birth_date') ? 'input-error' : '' }}"
                        >
                        @error('birth_date') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="sa-patient-conditions" class="form-label">Condições de saúde / notas clínicas (opcional)</label>
                        <textarea
                            id="sa-patient-conditions"
                            name="conditions"
                            rows="3"
                            maxlength="1000"
                            placeholder="Ex: Hipertensão, diabetes tipo 2, alergias medicamentosas..."
                            class="input {{ $errors->has('conditions') ? 'input-error' : '' }}"
                        >{{ old('conditions', $patient?->conditions) }}</textarea>
                        @error('conditions') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if ($patient && $patient->id !== $currentUser->id && $patientMembership)
                    <div class="border-t border-border-subtle pt-4">
                        <label for="sa-patient-permission" class="form-label">Nível de permissão do utente na interface</label>
                        <select
                            id="sa-patient-permission"
                            name="patient_permission"
                            class="input max-w-sm {{ $errors->has('patient_permission') ? 'input-error' : '' }}"
                        >
                            <option value="basic" @selected(old('patient_permission', $patientMembership->permission->value) === 'basic')>
                                Acesso básico (interface simplificada sem definições)
                            </option>
                            <option value="edit" @selected(old('patient_permission', $patientMembership->permission->value) === 'edit')>
                                Edição (pode gerir medicação e horários)
                            </option>
                            <option value="full" @selected(old('patient_permission', $patientMembership->permission->value) === 'full')>
                                Administrador completo
                            </option>
                        </select>
                        @error('patient_permission') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div class="grid gap-4 border-t border-border-subtle pt-4 sm:grid-cols-2">
                    <div>
                        <label for="sa-new-password" class="form-label">Redefinir palavra-passe do utente (opcional)</label>
                        <input
                            id="sa-new-password"
                            type="password"
                            name="new_password"
                            autocomplete="new-password"
                            placeholder="Deixe vazio para manter a atual"
                            class="input {{ $errors->has('new_password') ? 'input-error' : '' }}"
                        >
                        @error('new_password') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="sa-new-password-confirm" class="form-label">Confirmar nova palavra-passe</label>
                        <input
                            id="sa-new-password-confirm"
                            type="password"
                            name="new_password_confirmation"
                            autocomplete="new-password"
                            placeholder="Repita a nova palavra-passe"
                            class="input"
                        >
                    </div>
                </div>
            </section>

            <!-- Nucleus General Configuration -->
            <section class="card space-y-5 p-6">
                <div class="border-b border-border-subtle pb-3">
                    <h2 class="text-base font-bold text-ink">Configurações gerais do núcleo</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">Nome do núcleo e regras de escalonamento de alertas de toma.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-3">
                        <label for="sa-nucleus-name" class="form-label">Nome do núcleo</label>
                        <input
                            id="sa-nucleus-name"
                            type="text"
                            name="nucleus_name"
                            value="{{ old('nucleus_name', $nucleus->name) }}"
                            required
                            class="input {{ $errors->has('nucleus_name') ? 'input-error' : '' }}"
                        >
                        @error('nucleus_name') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="sa-interval" class="form-label">Intervalo entre lembretes (min)</label>
                        <input
                            id="sa-interval"
                            type="number"
                            min="1"
                            max="180"
                            name="notification_interval_minutes"
                            value="{{ old('notification_interval_minutes', $config->notification_interval_minutes) }}"
                            required
                            class="input tabular-nums {{ $errors->has('notification_interval_minutes') ? 'input-error' : '' }}"
                        >
                        @error('notification_interval_minutes') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="sa-retries" class="form-label">Tentativas antes de escalar</label>
                        <input
                            id="sa-retries"
                            type="number"
                            min="1"
                            max="10"
                            name="notification_retries"
                            value="{{ old('notification_retries', $config->notification_retries) }}"
                            required
                            class="input tabular-nums {{ $errors->has('notification_retries') ? 'input-error' : '' }}"
                        >
                        @error('notification_retries') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="sa-timeout" class="form-label">Timeout do dispositivo (min)</label>
                        <input
                            id="sa-timeout"
                            type="number"
                            min="5"
                            max="1440"
                            name="device_timeout_minutes"
                            value="{{ old('device_timeout_minutes', $config->device_timeout_minutes) }}"
                            required
                            class="input tabular-nums {{ $errors->has('device_timeout_minutes') ? 'input-error' : '' }}"
                        >
                        @error('device_timeout_minutes') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <!-- Quick Links to Other Super Admin Governance Tools -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <a href="{{ route('settings.members.index') }}" class="btn btn-outline btn-sm">Gerir membros e permissões</a>
                    <a href="{{ route('settings.invites.index') }}" class="btn btn-outline btn-sm">Gerar convites</a>
                    <a href="{{ route('settings.channels.index') }}" class="btn btn-outline btn-sm">Canais externos</a>
                </div>

                <button type="submit" class="btn btn-primary">Guardar todas as definições</button>
            </div>
        </form>
    </div>
</x-layouts.app>
