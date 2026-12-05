@php
    use App\Enums\MedicationStatus;

    $dayLabels = [0 => 'Dom', 1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb'];
    $canManageMeds = $nucleus && auth()->user()->can('manageMedications', $nucleus);
    $canManageSchedules = $nucleus && auth()->user()->can('manageSchedules', $nucleus);
    $formatQty = static fn (float $n): string => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
@endphp

<x-layouts.app title="Inventário">
    <div class="space-y-6" data-tab-group>
        <!-- Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">Inventário</h1>
                @if ($nucleus)
                    <p class="mt-0.5 text-sm text-ink-muted">{{ $nucleus->name }}</p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($canManageMeds)
                    <a href="{{ route('inventory.create') }}" class="btn btn-primary">
                        + Adicionar medicamento
                    </a>
                @endif
            </div>
        </div>

        @if (! $nucleus)
            <x-empty-state
                title="Sem núcleo ativo"
                description="Aceite um convite ou crie um núcleo para gerir medicamentos e horários de toma."
            />
        @else
            <!-- Tab Bar -->
            <div role="tablist" aria-label="Secções do inventário" class="flex items-center gap-2">
                <button
                    type="button"
                    role="tab"
                    data-tab-trigger="medicamentos"
                    aria-selected="{{ $activeTab === 'medicamentos' ? 'true' : 'false' }}"
                    @class([
                        'rounded-full border px-4 py-2 text-sm font-semibold transition-colors',
                        'border-brand bg-brand-soft text-brand' => $activeTab === 'medicamentos',
                        'border-border-subtle bg-surface text-ink-muted hover:text-ink' => $activeTab !== 'medicamentos',
                    ])
                >
                    Medicamentos ({{ $medications->count() }})
                </button>
                <button
                    type="button"
                    role="tab"
                    data-tab-trigger="regimes"
                    aria-selected="{{ $activeTab === 'regimes' ? 'true' : 'false' }}"
                    @class([
                        'rounded-full border px-4 py-2 text-sm font-semibold transition-colors',
                        'border-brand bg-brand-soft text-brand' => $activeTab === 'regimes',
                        'border-border-subtle bg-surface text-ink-muted hover:text-ink' => $activeTab !== 'regimes',
                    ])
                >
                    Regimes ({{ $schedules->count() }})
                </button>
            </div>

            <!-- Panel: Medicamentos -->
            <div data-tab-panel="medicamentos" class="{{ $activeTab === 'medicamentos' ? '' : 'hidden' }} space-y-4">
                @if ($medications->isEmpty())
                    <x-empty-state
                        title="Sem medicamentos registados"
                        description="Adicione o primeiro medicamento ao inventário para acompanhar o stock e configurar horários."
                    >
                        @if ($canManageMeds)
                            <x-slot:action>
                                <a href="{{ route('inventory.create') }}" class="btn btn-primary">
                                    + Adicionar medicamento
                                </a>
                            </x-slot:action>
                        @endif
                    </x-empty-state>
                @else
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($medications as $medication)
                            @php
                                $status = $medication->status;
                                $cardClasses = match ($status) {
                                    MedicationStatus::LowStock => 'border-warning-border bg-warning-bg',
                                    MedicationStatus::OutOfStock, MedicationStatus::Expired => 'border-danger-border bg-danger-bg',
                                    default => 'border-border-subtle bg-surface',
                                };
                                $pillClasses = match ($status) {
                                    MedicationStatus::LowStock => 'bg-warning/15 text-warning',
                                    MedicationStatus::OutOfStock, MedicationStatus::Expired => 'bg-danger/15 text-danger',
                                    default => 'bg-brand-soft text-brand',
                                };
                                $pillText = match ($status) {
                                    MedicationStatus::LowStock => '⚠ Stock baixo',
                                    MedicationStatus::OutOfStock => '! Sem stock',
                                    MedicationStatus::Expired => '! Fora de validade',
                                    default => '✓ Stock normal',
                                };
                                $barClasses = match ($status) {
                                    MedicationStatus::LowStock => 'bg-warning',
                                    MedicationStatus::OutOfStock, MedicationStatus::Expired => 'bg-danger',
                                    default => 'bg-brand',
                                };
                                $percent = $medication->stockPercentage();
                            @endphp

                            <article class="rounded-2xl border p-5 transition-shadow hover:shadow-xs {{ $cardClasses }}">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h2 class="truncate text-lg font-bold text-ink">{{ $medication->name }}</h2>
                                        <p class="mt-1 text-xs text-ink-muted">
                                            Dose: <span class="font-medium text-ink tabular-nums">{{ $formatQty($medication->dosage_quantity) }} {{ $medication->unit_type }}</span>
                                            @if ($medication->expiry_date)
                                                · Validade: <span class="font-medium text-ink tabular-nums">{{ $medication->expiry_date->format('m/Y') }}</span>
                                            @endif
                                        </p>
                                    </div>

                                    <span class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold {{ $pillClasses }}">
                                        {{ $pillText }}
                                    </span>
                                </div>

                                <div class="mt-4">
                                    <div class="flex items-baseline justify-between gap-2 text-sm">
                                        <p class="font-bold text-ink tabular-nums">
                                            {{ $formatQty($medication->total_quantity) }} {{ $medication->unit_type }}
                                            <span class="font-normal text-ink-muted">— mínimo {{ $formatQty($medication->min_quantity) }}</span>
                                        </p>
                                        <span class="text-xs font-semibold text-ink-muted tabular-nums">{{ $percent }}%</span>
                                    </div>

                                    <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-surface/80 ring-1 ring-border-subtle">
                                        <div class="h-full rounded-full transition-all {{ $barClasses }}" style="width: {{ $percent }}%"></div>
                                    </div>
                                </div>

                                @if ($medication->description)
                                    <p class="mt-3 text-xs text-ink-muted">{{ $medication->description }}</p>
                                @endif

                                @if ($canManageMeds)
                                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 pt-2">
                                        <button
                                            type="button"
                                            data-modal-open="stock-modal-{{ $medication->id }}"
                                            class="btn btn-outline btn-sm"
                                        >
                                            Atualizar stock
                                        </button>

                                        <button
                                            type="button"
                                            data-modal-open="delete-med-modal-{{ $medication->id }}"
                                            class="text-xs font-medium text-danger hover:underline"
                                        >
                                            Remover
                                        </button>
                                    </div>

                                    <!-- Update Stock Modal -->
                                    <div
                                        id="stock-modal-{{ $medication->id }}"
                                        data-modal
                                        role="dialog"
                                        aria-modal="true"
                                        aria-labelledby="stock-modal-{{ $medication->id }}-title"
                                        aria-hidden="true"
                                        class="fixed inset-0 z-50 hidden overflow-y-auto bg-ink/50 p-4 backdrop-blur-xs"
                                    >
                                        <div class="flex min-h-full items-center justify-center" data-modal-backdrop>
                                            <div data-modal-dialog class="w-full max-w-md rounded-2xl border border-border-subtle bg-surface p-6 shadow-xl">
                                                <div class="flex items-start justify-between gap-4 border-b border-border-subtle pb-3">
                                                    <h3 id="stock-modal-{{ $medication->id }}-title" class="text-lg font-semibold text-ink">
                                                        Atualizar stock — {{ $medication->name }}
                                                    </h3>
                                                    <button type="button" data-modal-close class="rounded-lg p-1 text-sm font-semibold text-ink-muted hover:text-ink" aria-label="Fechar">✕</button>
                                                </div>

                                                <form method="POST" action="{{ route('inventory.update', $medication) }}" class="mt-4 space-y-4">
                                                    @csrf
                                                    @method('PATCH')

                                                    <div>
                                                        <label for="stock-qty-{{ $medication->id }}" class="form-label">Quantidade em stock ({{ $medication->unit_type }})</label>
                                                        <input
                                                            id="stock-qty-{{ $medication->id }}"
                                                            type="number"
                                                            step="0.01"
                                                            min="0"
                                                            name="total_quantity"
                                                            value="{{ $formatQty($medication->total_quantity) }}"
                                                            required
                                                            class="input tabular-nums"
                                                        >
                                                    </div>

                                                    <div>
                                                        <label for="stock-expiry-{{ $medication->id }}" class="form-label">Data de validade</label>
                                                        <input
                                                            id="stock-expiry-{{ $medication->id }}"
                                                            type="date"
                                                            name="expiry_date"
                                                            value="{{ $medication->expiry_date?->toDateString() }}"
                                                            class="input"
                                                        >
                                                    </div>

                                                    <div>
                                                        <label for="stock-opened-{{ $medication->id }}" class="form-label">Data de abertura da embalagem</label>
                                                        <input
                                                            id="stock-opened-{{ $medication->id }}"
                                                            type="date"
                                                            name="opened_at"
                                                            value="{{ $medication->opened_at?->toDateString() }}"
                                                            class="input"
                                                        >
                                                    </div>

                                                    <div class="flex justify-end gap-3 pt-2">
                                                        <button type="button" data-modal-close class="btn btn-ghost">Cancelar</button>
                                                        <button type="submit" class="btn btn-primary">Guardar stock</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <x-modal-confirm
                                        :id="'delete-med-modal-' . $medication->id"
                                        title="Remover medicamento"
                                        :message="'Tem a certeza que pretende remover ' . $medication->name . ' do inventário?'"
                                        :action="route('inventory.destroy', $medication)"
                                        method="DELETE"
                                        confirm-label="Remover"
                                    />
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Panel: Regimes -->
            <div data-tab-panel="regimes" class="{{ $activeTab === 'regimes' ? '' : 'hidden' }} space-y-4">
                @if ($canManageSchedules)
                    <div class="flex justify-end">
                        <a href="{{ route('schedules.create') }}" class="btn btn-primary btn-sm">
                            + Novo regime
                        </a>
                    </div>
                @endif

                @if ($schedules->isEmpty())
                    <x-empty-state
                        title="Sem regimes configurados"
                        description="Crie um regime de horários para agendar automaticamente as tomas diárias."
                    >
                        @if ($canManageSchedules)
                            <x-slot:action>
                                <a href="{{ route('schedules.create') }}" class="btn btn-primary">
                                    + Novo regime
                                </a>
                            </x-slot:action>
                        @endif
                    </x-empty-state>
                @else
                    <div class="space-y-3">
                        @foreach ($schedules as $schedule)
                            <article class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                                <div class="space-y-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-base font-bold text-ink">
                                            {{ $schedule->label ?: 'Regime #' . $schedule->id }}
                                        </h3>
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $schedule->is_active ? 'bg-brand-soft text-brand' : 'bg-canvas text-ink-muted' }}">
                                            {{ $schedule->is_active ? 'Ativo' : 'Pausado' }}
                                        </span>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                                        <span>Horários:</span>
                                        @foreach ($schedule->times_to_take ?? [] as $time)
                                            <span class="rounded-full bg-brand-soft px-2.5 py-0.5 font-semibold text-brand tabular-nums">{{ $time }}</span>
                                        @endforeach
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                        @foreach ($dayLabels as $dayIndex => $dayLabel)
                                            @php $selectedDay = in_array($dayIndex, array_map('intval', $schedule->week_days ?? []), true); @endphp
                                            <span @class([
                                                'rounded-full px-2 py-0.5 font-medium',
                                                'bg-brand text-white' => $selectedDay,
                                                'bg-canvas text-ink-muted' => ! $selectedDay,
                                            ])>
                                                {{ $dayLabel }}
                                            </span>
                                        @endforeach
                                    </div>

                                    <p class="text-xs text-ink-muted">
                                        Medicamentos:
                                        <span class="font-medium text-ink">
                                            {{ $schedule->medications->pluck('name')->join(', ') ?: 'Nenhum' }}
                                        </span>
                                    </p>
                                </div>

                                @if ($canManageSchedules)
                                    <div class="flex items-center gap-2">
                                        <form method="POST" action="{{ route('schedules.update', $schedule) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $schedule->is_active ? 0 : 1 }}">
                                            <button type="submit" class="btn btn-ghost btn-sm">
                                                {{ $schedule->is_active ? 'Pausar' : 'Ativar' }}
                                            </button>
                                        </form>

                                        <button
                                            type="button"
                                            data-modal-open="delete-schedule-modal-{{ $schedule->id }}"
                                            class="btn btn-sm border-danger/30 bg-surface text-danger hover:bg-danger-bg"
                                        >
                                            Eliminar
                                        </button>

                                        <x-modal-confirm
                                            :id="'delete-schedule-modal-' . $schedule->id"
                                            title="Eliminar regime"
                                            message="Tem a certeza que pretende eliminar este regime de medicação?"
                                            :action="route('schedules.destroy', $schedule)"
                                            method="DELETE"
                                            confirm-label="Eliminar"
                                        />
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-layouts.app>
