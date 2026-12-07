@php
    use App\Enums\MedicationStatus;
    $formatQty = static fn (float $n): string => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
@endphp

<x-layouts.app title="Início">
    @if (! $activeNucleus)
        <!-- Caregiver Nuclei List Hub & Invite Code Onboarding -->
        <div class="space-y-6 py-2">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">
                    Olá, {{ \Illuminate\Support\Str::before($user->name, ' ') }}
                </h1>
                <p class="mt-1 text-sm text-ink-muted">
                    @if ($nuclei->isNotEmpty())
                        Selecione o núcleo que pretende acompanhar ou associe-se a outro com código de convite.
                    @else
                        Ainda não está associado(a) a nenhum núcleo de cuidados.
                    @endif
                </p>
            </div>

            @if ($nuclei->isNotEmpty())
                <section class="grid gap-4 md:grid-cols-2">
                    @foreach ($nuclei as $nucleus)
                        @php
                            $membership = $nucleus->members->first();
                            $unread = (int) ($nucleus->unread_notifications_count ?? 0);
                        @endphp
                        <article class="card flex flex-col justify-between gap-4 p-5">
                            <div class="space-y-2">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h2 class="truncate text-lg font-bold text-ink">{{ $nucleus->name }}</h2>
                                        @if ($nucleus->patient)
                                            <p class="mt-0.5 text-xs text-ink-muted">
                                                Utente: <span class="font-semibold text-ink">{{ $nucleus->patient->name }}</span>
                                            </p>
                                        @endif
                                    </div>
                                    @if ($unread > 0)
                                        <span class="shrink-0 rounded-full bg-danger px-2.5 py-0.5 text-xs font-bold text-white tabular-nums">
                                            {{ $unread }} {{ $unread === 1 ? 'alerta' : 'alertas' }}
                                        </span>
                                    @endif
                                </div>
                                @if ($membership)
                                    <span class="inline-flex rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-semibold text-brand">
                                        {{ $membership->permissionLabel() }}
                                    </span>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('nucleus.switch') }}">
                                @csrf
                                <input type="hidden" name="nucleus_id" value="{{ $nucleus->id }}">
                                <button type="submit" class="btn btn-primary w-full">
                                    Entrar no núcleo &rarr;
                                </button>
                            </form>
                        </article>
                    @endforeach
                </section>
            @endif

            <div class="card max-w-xl space-y-4 p-6">
                <h2 class="text-base font-bold text-ink">Entrar num núcleo com código de convite</h2>
                <p class="text-sm text-ink-muted">
                    Peça ao utente ou ao administrador do núcleo um código (ex: <span class="font-mono font-semibold text-ink">CD-XXXX-XXXX</span>) ou clique no link de convite recebido.
                </p>

                <form method="POST" action="{{ route('invites.accept-code') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="invite-code" class="form-label">Código de convite</label>
                        <input
                            id="invite-code"
                            type="text"
                            name="code"
                            value="{{ old('code') }}"
                            required
                            placeholder="CD-XXXX-XXXX"
                            class="input font-mono uppercase {{ $errors->has('code') ? 'input-error' : '' }}"
                        >
                        @error('code') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary w-full">Entrar no núcleo</button>
                </form>
            </div>
        </div>
    @else
        @php
            $heroState = $vm['heroState'];
            $heroDose = $vm['heroDose'];
            $nextDose = $vm['nextDose'];
            $patientFirstName = $vm['patientFirstName'];
            $patientStatus = $vm['patientStatus'];
            $canConfirm = $user->can('confirmDose', $activeNucleus);

            $heroCardClasses = match ($heroState) {
                'missed' => 'border-danger-border bg-danger-bg',
                'delayed' => 'border-warning-border bg-warning-bg',
                default => 'border-brand/30 bg-brand-mint',
            };

            $heroBadgeClasses = match ($heroState) {
                'missed' => 'bg-danger text-white',
                'delayed' => 'bg-warning text-white',
                default => 'bg-brand text-white',
            };

            $heroBtnClasses = match ($heroState) {
                'missed' => 'btn-danger',
                'delayed' => 'btn-warning',
                default => 'btn-primary',
            };
        @endphp

        <div
            id="home-live-region"
            data-partial-region="home"
            data-live-home
            data-nucleus-id="{{ $activeNucleus->id }}"
            data-snapshot-url="{{ route('nuclei.today-snapshot', $activeNucleus) }}"
            class="space-y-6"
        >
            <!-- Top Row: Greeting & Mobile Switcher -->
            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <p class="text-sm font-medium text-ink-muted">{{ $vm['greeting'] }},</p>
                    <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">
                        {{ $vm['viewerFirstName'] }}
                    </h1>
                </div>

                <x-nucleus-switcher
                    :nuclei="$nuclei"
                    :active-nucleus="$activeNucleus"
                    :membership-label="$vm['membership']?->permissionLabel()"
                />
            </div>

            <!-- Main 2-column responsive layout -->
            <div class="grid gap-6 lg:grid-cols-12">
                <!-- Left Column: Hero Dose Card + Stock Alerts + Patient Status (Caregiver) -->
                <div class="space-y-4 lg:col-span-6">
                    <!-- Hero Card -->
                    <section
                        data-hero-card
                        data-hero-state="{{ $heroState }}"
                        data-hero-dose-id="{{ $heroDose?->id ?? '' }}"
                        class="rounded-2xl border p-6 {{ $heroCardClasses }}"
                    >
                        @if ($heroState === 'empty')
                            <div class="space-y-3 text-center">
                                <h2 class="text-lg font-bold text-ink">Sem tomas agendadas para hoje</h2>
                                <p class="text-sm text-ink-muted">
                                    Configure medicamentos e horários no inventário para ativar os lembretes diários.
                                </p>
                                @can('manageMedications', $activeNucleus)
                                    <div class="pt-2">
                                        <a href="{{ route('inventory.create') }}" class="btn btn-primary">
                                            + Adicionar medicamento
                                        </a>
                                    </div>
                                @endcan
                            </div>
                        @elseif ($heroState === 'confirmed')
                            <div class="space-y-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand px-3 py-1 text-xs font-semibold text-white">
                                    ✓ Toma registada
                                </span>
                                <h2 class="text-xl font-bold text-ink">
                                    @if ($user->isCaregiver())
                                        {{ $patientFirstName }} tomou {{ $heroDose->medication->name }} das {{ $heroDose->scheduled_for->format('H:i') }}
                                    @else
                                        Tomou o {{ $heroDose->medication->name }} das {{ $heroDose->scheduled_for->format('H:i') }}
                                    @endif
                                </h2>
                                <p class="text-sm text-ink-muted">{{ $vm['heroDoseText'] }}</p>

                                @if ($nextDose)
                                    <div class="border-t border-brand/20 pt-3 text-sm font-medium text-brand tabular-nums">
                                        Próxima toma: {{ $nextDose->scheduled_for->format('H:i') }} — {{ $nextDose->medication->name }}
                                    </div>
                                @endif
                            </div>
                        @else
                            @php
                                $timeBadge = match ($heroState) {
                                    'missed' => "Há {$vm['overdueMinutes']} min · Não tomado",
                                    'delayed' => "Há {$vm['overdueMinutes']} min · Em atraso",
                                    default => abs(now()->diffInMinutes($heroDose->scheduled_for)) <= 15
                                        ? 'Agora'
                                        : 'Às ' . $heroDose->scheduled_for->format('H:i'),
                                };
                            @endphp

                            <div class="space-y-4">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold tabular-nums {{ $heroBadgeClasses }}">
                                        {{ $timeBadge }}
                                    </span>
                                    <span class="text-sm font-bold text-ink tabular-nums">
                                        {{ $heroDose->scheduled_for->format('H:i') }}
                                    </span>
                                </div>

                                <div>
                                    <h2 class="text-2xl font-bold tracking-tight text-ink">
                                        {{ $heroDose->medication->name }}
                                    </h2>
                                    <p class="mt-1 text-sm font-medium text-ink-muted">
                                        {{ $vm['heroDoseText'] }}
                                        @if ($heroDose->medication->description)
                                            · {{ $heroDose->medication->description }}
                                        @endif
                                    </p>
                                </div>

                                @if ($user->isCaregiver())
                                    <div class="flex flex-col gap-2.5 pt-1 sm:flex-row">
                                        @if ($patientStatus['phone'])
                                            <a href="tel:{{ $patientStatus['phone'] }}" class="btn {{ $heroBtnClasses }} flex-1">
                                                Ligar a {{ $patientFirstName }}
                                            </a>
                                            <a href="sms:{{ $patientStatus['phone'] }}" class="btn btn-outline flex-1">
                                                Mensagem
                                            </a>
                                        @else
                                            <span class="text-xs text-ink-muted">Telefone do utente não definido.</span>
                                        @endif
                                    </div>

                                    @if ($canConfirm)
                                        <form
                                            method="POST"
                                            action="{{ route('doses.confirm', $heroDose) }}"
                                            data-offline-confirm
                                            data-dose-id="{{ $heroDose->id }}"
                                            class="pt-1 text-center"
                                        >
                                            @csrf
                                            <button type="submit" class="text-xs font-semibold text-brand underline hover:text-brand-hover">
                                                Registar toma manualmente
                                            </button>
                                        </form>
                                    @endif
                                @elseif ($canConfirm)
                                    <form
                                        method="POST"
                                        action="{{ route('doses.confirm', $heroDose) }}"
                                        data-offline-confirm
                                        data-dose-id="{{ $heroDose->id }}"
                                        data-submit-once
                                    >
                                        @csrf
                                        <button type="submit" class="btn {{ $heroBtnClasses }} btn-lg w-full">
                                            ✓ Confirmar toma
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </section>

                    <!-- Stock Alert Pills -->
                    @foreach ($vm['stockAlerts'] as $med)
                        @php $isOut = $med->status === MedicationStatus::OutOfStock; @endphp
                        <div class="flex items-center justify-between gap-3 rounded-2xl border px-4 py-3 text-sm font-semibold {{ $isOut ? 'border-danger-border bg-danger-bg text-danger' : 'border-warning-border bg-warning-bg text-warning' }}">
                            <span>
                                @if ($isOut)
                                    ! Sem stock: {{ $med->name }}
                                @else
                                    ⚠ Stock Baixo: {{ $med->name }} ({{ $formatQty($med->total_quantity) }} {{ $med->unit_type }})
                                @endif
                            </span>
                            <a href="{{ route('inventory.index') }}" class="shrink-0 text-xs underline">Ver inventário</a>
                        </div>
                    @endforeach

                    <!-- Caregiver: Patient Live Status -->
                    @if ($user->isCaregiver())
                        <section data-patient-status class="card p-5">
                            <h2 class="text-base font-bold text-ink">
                                Estado de {{ $patientFirstName }}
                            </h2>

                            <dl class="mt-3 divide-y divide-border-subtle text-sm">
                                <div class="flex items-center justify-between py-2.5">
                                    <dt class="text-ink-muted">
                                        {{ $patientStatus['metric']['label'] ?? 'Oxigénio' }}
                                    </dt>
                                    <dd data-status-metric class="font-semibold tabular-nums {{ ($patientStatus['metric']['is_irregular'] ?? false) ? 'text-danger' : 'text-brand' }}">
                                        @if ($patientStatus['metric'])
                                            {{ $patientStatus['metric']['value'] }} — {{ $patientStatus['metric']['status_text'] }}
                                        @else
                                            <span class="text-ink-muted">Sem registo</span>
                                        @endif
                                    </dd>
                                </div>

                                <div class="flex items-center justify-between py-2.5">
                                    <dt class="text-ink-muted">Localização</dt>
                                    <dd data-status-location class="font-semibold text-ink">{{ $patientStatus['location'] }}</dd>
                                </div>

                                <div class="flex items-center justify-between py-2.5">
                                    <dt class="text-ink-muted">Dispositivo</dt>
                                    <dd data-status-device class="font-semibold {{ $patientStatus['device_tone'] === 'brand' ? 'text-brand' : ($patientStatus['device_tone'] === 'danger' ? 'text-danger' : 'text-ink-muted') }}">
                                        {{ $patientStatus['device_label'] }}
                                    </dd>
                                </div>
                            </dl>
                        </section>
                    @endif
                </div>

                <!-- Right Column: Avisos + Doses de hoje -->
                <div class="space-y-4 lg:col-span-6">
                    @if (! empty($vm['avisos']))
                        <section data-avisos-list class="space-y-2.5">
                            <h2 class="text-sm font-bold uppercase tracking-wider text-ink-muted">Avisos</h2>
                            @foreach ($vm['avisos'] as $aviso)
                                <div class="rounded-2xl border px-4 py-3 text-sm font-medium {{ $aviso['tone'] === 'danger' ? 'border-danger-border bg-danger-bg text-danger' : 'border-warning-border bg-warning-bg text-warning' }}">
                                    {{ $aviso['text'] }}
                                </div>
                            @endforeach
                        </section>
                    @endif

                    <section data-doses-list class="card p-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-bold text-ink">Doses de hoje</h2>
                            <span class="text-xs font-medium text-ink-muted tabular-nums">
                                {{ now()->format('d/m/Y') }}
                            </span>
                        </div>

                        @if ($vm['doseRows']->isEmpty())
                            <p class="mt-4 text-sm text-ink-muted">Nenhuma toma agendada para hoje.</p>
                        @else
                            <ul class="mt-3 divide-y divide-border-subtle">
                                @foreach ($vm['doseRows'] as $row)
                                    @php
                                        $pillClass = match ($row['badge_tone']) {
                                            'brand' => 'bg-brand-soft text-brand',
                                            'danger' => 'bg-danger-bg text-danger',
                                            'warning' => 'bg-warning-bg text-warning',
                                            default => 'bg-canvas text-ink-muted',
                                        };
                                    @endphp
                                    <li data-dose-row-id="{{ $row['model']->id }}" class="flex items-center justify-between gap-3 py-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="w-12 shrink-0 text-sm font-bold text-ink tabular-nums">
                                                {{ $row['time'] }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-ink">
                                                    {{ $row['medication_name'] }}
                                                </p>
                                                <p class="text-xs text-ink-muted">{{ $row['dose_text'] }}</p>
                                            </div>
                                        </div>

                                        <span data-dose-badge class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold {{ $pillClass }}">
                                            {{ $row['badge_label'] }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                </div>
            </div>
        </div>
    @endif
</x-layouts.app>
