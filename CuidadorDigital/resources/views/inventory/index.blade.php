@php
    use App\Enums\MedicationPackageStatus;
    use App\Enums\MedicationStatus;

    $dayLabels = [0 => 'Dom', 1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb'];
    $unitOptions = ['comprimidos', 'cápsulas', 'saquetas', 'unidades', 'ml', 'gotas', 'xarope', 'colírio', 'creme', 'pomada', 'gel', 'suspensão', 'spray', 'ampolas'];
    $packageTypes = ['caixa', 'frasco', 'bisnaga', 'conta-gotas', 'blister', 'embalagem', 'spray', 'ampolas'];
    $canManageMeds = $nucleus && auth()->user()->can('manageMedications', $nucleus);
    $canManageSchedules = $nucleus && auth()->user()->can('manageSchedules', $nucleus);
    $formatQty = static fn (float $n): string => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
@endphp

<x-layouts.app title="Inventário">
    <div id="inventory-live-region" data-partial-region="inventory" class="space-y-6" data-tab-group>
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
                    <button type="button" data-modal-open="create-med-modal" class="btn btn-primary">
                        + Adicionar medicamento
                    </button>
                @endif
                @if ($canManageSchedules)
                    <button type="button" data-modal-open="create-schedule-modal" class="btn btn-outline">
                        + Novo regime
                    </button>
                @endif
            </div>
        </div>

        @if (! $nucleus)
            <x-empty-state
                title="Sem núcleo ativo"
                description="Selecione um núcleo ou aceite um convite para gerir medicamentos e horários de toma."
            >
                <x-slot:action>
                    <a href="{{ auth()->user()->isCaregiver() ? route('nuclei.index') : route('home') }}" class="btn btn-primary">
                        {{ auth()->user()->isCaregiver() ? 'Escolher núcleo' : 'Ir para Início' }}
                    </a>
                </x-slot:action>
            </x-empty-state>
        @else
            @if ($errors->any())
                <x-alert type="error">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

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
                        description="Adicione o primeiro medicamento e as respetivas embalagens ao inventário."
                    >
                        @if ($canManageMeds)
                            <x-slot:action>
                                <button type="button" data-modal-open="create-med-modal" class="btn btn-primary">
                                    + Adicionar medicamento
                                </button>
                            </x-slot:action>
                        @endif
                    </x-empty-state>
                @else
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($medications as $medication)
                            @php
                                $status = $medication->status;
                                $packages = $medication->packages ?? collect();
                                $openCount = $packages->where('status', MedicationPackageStatus::Open)->count();
                                $sealedCount = $packages->where('status', MedicationPackageStatus::Sealed)->count();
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

                            <article class="flex flex-col justify-between rounded-2xl border p-5 transition-shadow hover:shadow-xs {{ $cardClasses }}">
                                <div>
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <h2 class="truncate text-lg font-bold text-ink">{{ $medication->name }}</h2>
                                            <p class="mt-1 text-xs text-ink-muted">
                                                Dose: <span class="font-medium text-ink tabular-nums">{{ $formatQty($medication->dosage_quantity) }} {{ $medication->unit_type }}</span>
                                                · Alerta após abertura: <span class="font-medium text-ink">{{ $medication->openedAlertPeriodLabel() }}</span>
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

                                    <!-- Physical Package Instances (Boxes, Bottles, Tubes, etc.) -->
                                    <div class="mt-4 space-y-2 border-t border-border-subtle/80 pt-3">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-xs font-bold uppercase tracking-wider text-ink-muted">
                                                Embalagens ({{ $packages->count() }})
                                                @if ($packages->isNotEmpty())
                                                    <span class="font-normal normal-case">· {{ $openCount }} aberta, {{ $sealedCount }} por abrir</span>
                                                @endif
                                            </p>
                                            @if ($canManageMeds)
                                                <button
                                                    type="button"
                                                    data-modal-open="add-pkg-modal-{{ $medication->id }}"
                                                    class="text-xs font-semibold text-brand hover:underline"
                                                >
                                                    + Embalagem
                                                </button>
                                            @endif
                                        </div>

                                        @if ($packages->isEmpty())
                                            <p class="text-xs text-ink-muted">Sem instâncias registadas. Adicione caixas ou frascos acima.</p>
                                        @else
                                            <div class="space-y-2">
                                                @foreach ($packages as $pkg)
                                                    @php
                                                        $pkg->setRelation('medication', $medication);
                                                        $pkgBadge = match ($pkg->status) {
                                                            MedicationPackageStatus::Open => 'bg-brand text-white',
                                                            MedicationPackageStatus::Sealed => 'bg-brand-soft text-brand',
                                                            MedicationPackageStatus::Expired => 'bg-danger/15 text-danger',
                                                            MedicationPackageStatus::Empty, MedicationPackageStatus::Discarded => 'bg-canvas text-ink-muted',
                                                        };
                                                        $pkgOpenExpiry = $pkg->openExpiryDate();
                                                        $pkgOverdue = $pkg->isOpenTooLong();
                                                    @endphp
                                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-border-subtle bg-surface/90 px-3 py-2 text-xs">
                                                        <div class="min-w-0 flex-1 space-y-0.5">
                                                            <div class="flex flex-wrap items-center gap-1.5">
                                                                <span class="font-semibold text-ink">{{ $pkg->displayLabel() }}</span>
                                                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $pkgBadge }}">
                                                                    {{ $pkg->status->label() }}
                                                                </span>
                                                                @if ($pkgOverdue)
                                                                    <span class="rounded-full bg-danger px-2 py-0.5 text-[10px] font-bold text-white">
                                                                        Aberta há &gt; {{ $pkg->openAlertMonths() === 3 ? '3 meses' : '1 ano' }}
                                                                    </span>
                                                                @endif
                                                            </div>
                                                            <p class="text-[11px] text-ink-muted tabular-nums">
                                                                {{ $formatQty($pkg->remaining_quantity) }} / {{ $formatQty($pkg->initial_quantity) }} {{ $medication->unit_type }}
                                                                @if ($pkg->expiry_date)
                                                                    · Val.: {{ $pkg->expiry_date->format('m/Y') }}
                                                                @endif
                                                                @if ($pkg->opened_at)
                                                                    · Aberta: {{ $pkg->opened_at->format('d/m/Y') }}
                                                                    @if ($pkgOpenExpiry)
                                                                        (até {{ $pkgOpenExpiry->format('d/m/Y') }})
                                                                    @endif
                                                                @endif
                                                            </p>
                                                        </div>

                                                        @if ($canManageMeds)
                                                            <div class="flex shrink-0 items-center gap-2">
                                                                <button
                                                                    type="button"
                                                                    data-modal-open="edit-pkg-modal-{{ $pkg->id }}"
                                                                    class="font-semibold text-brand hover:underline"
                                                                >
                                                                    Editar
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    data-modal-open="delete-pkg-modal-{{ $pkg->id }}"
                                                                    class="font-medium text-danger hover:underline"
                                                                >
                                                                    ✕
                                                                </button>
                                                            </div>

                                                            <!-- Force-Edit Package Instance Modal -->
                                                            <div
                                                                id="edit-pkg-modal-{{ $pkg->id }}"
                                                                data-modal
                                                                role="dialog"
                                                                aria-modal="true"
                                                                aria-labelledby="edit-pkg-modal-{{ $pkg->id }}-title"
                                                                aria-hidden="true"
                                                                class="fixed inset-0 z-50 hidden overflow-y-auto bg-ink/50 p-4 backdrop-blur-xs"
                                                            >
                                                                <div class="flex min-h-full items-center justify-center" data-modal-backdrop>
                                                                    <div data-modal-dialog class="w-full max-w-lg rounded-2xl border border-border-subtle bg-surface p-6 shadow-xl">
                                                                        <div class="flex items-start justify-between gap-4 border-b border-border-subtle pb-3">
                                                                            <div>
                                                                                <h3 id="edit-pkg-modal-{{ $pkg->id }}-title" class="text-lg font-semibold text-ink">
                                                                                    Editar instância — {{ $pkg->displayLabel() }}
                                                                                </h3>
                                                                                <p class="mt-0.5 text-xs text-ink-muted">
                                                                                    Pode alterar ou forçar qualquer estado ou dado desta embalagem.
                                                                                </p>
                                                                            </div>
                                                                            <button type="button" data-modal-close class="rounded-lg p-1 text-sm font-semibold text-ink-muted hover:text-ink" aria-label="Fechar">✕</button>
                                                                        </div>

                                                                        <form
                                                                            method="POST"
                                                                            action="{{ route('inventory.packages.update', [$medication, $pkg]) }}"
                                                                            data-ajax-partial="inventory"
                                                                            class="mt-4 space-y-4 text-left"
                                                                        >
                                                                            @csrf
                                                                            @method('PATCH')
                                                                            <div data-form-error class="hidden rounded-xl border border-danger-border bg-danger-bg px-3.5 py-2 text-xs font-medium text-danger"></div>

                                                                            <div class="grid gap-3 sm:grid-cols-2">
                                                                                <div>
                                                                                    <label for="pkg-label-{{ $pkg->id }}" class="form-label">Identificação</label>
                                                                                    <input id="pkg-label-{{ $pkg->id }}" type="text" name="label" value="{{ $pkg->label }}" maxlength="80" class="input">
                                                                                </div>

                                                                                <div>
                                                                                    <label for="pkg-type-{{ $pkg->id }}" class="form-label">Tipo de embalagem</label>
                                                                                    <select id="pkg-type-{{ $pkg->id }}" name="package_type" required class="input">
                                                                                        @foreach ($packageTypes as $pt)
                                                                                            <option value="{{ $pt }}" @selected($pkg->package_type === $pt)>{{ ucfirst($pt) }}</option>
                                                                                        @endforeach
                                                                                        @if (! in_array($pkg->package_type, $packageTypes, true))
                                                                                            <option value="{{ $pkg->package_type }}" selected>{{ ucfirst($pkg->package_type) }}</option>
                                                                                        @endif
                                                                                    </select>
                                                                                </div>

                                                                                <div class="sm:col-span-2">
                                                                                    <label for="pkg-status-{{ $pkg->id }}" class="form-label">Estado da embalagem (forçar estado)</label>
                                                                                    <select id="pkg-status-{{ $pkg->id }}" name="status" required class="input">
                                                                                        @foreach (MedicationPackageStatus::cases() as $pkgStatus)
                                                                                            <option value="{{ $pkgStatus->value }}" @selected($pkg->status === $pkgStatus)>
                                                                                                {{ $pkgStatus->label() }}
                                                                                            </option>
                                                                                        @endforeach
                                                                                    </select>
                                                                                </div>

                                                                                <div>
                                                                                    <label for="pkg-remaining-{{ $pkg->id }}" class="form-label">Quantidade restante ({{ $medication->unit_type }})</label>
                                                                                    <input id="pkg-remaining-{{ $pkg->id }}" type="number" step="0.01" min="0" name="remaining_quantity" value="{{ $formatQty($pkg->remaining_quantity) }}" required class="input tabular-nums">
                                                                                </div>

                                                                                <div>
                                                                                    <label for="pkg-initial-{{ $pkg->id }}" class="form-label">Capacidade inicial ({{ $medication->unit_type }})</label>
                                                                                    <input id="pkg-initial-{{ $pkg->id }}" type="number" step="0.01" min="0" name="initial_quantity" value="{{ $formatQty($pkg->initial_quantity) }}" required class="input tabular-nums">
                                                                                </div>

                                                                                <div>
                                                                                    <label for="pkg-expiry-{{ $pkg->id }}" class="form-label">Validade impressa</label>
                                                                                    <input id="pkg-expiry-{{ $pkg->id }}" type="date" name="expiry_date" value="{{ $pkg->expiry_date?->toDateString() }}" class="input">
                                                                                </div>

                                                                                <div>
                                                                                    <label for="pkg-opened-{{ $pkg->id }}" class="form-label">Data de abertura (opcional)</label>
                                                                                    <input id="pkg-opened-{{ $pkg->id }}" type="date" name="opened_at" max="{{ now()->toDateString() }}" value="{{ $pkg->opened_at?->toDateString() }}" class="input">
                                                                                </div>

                                                                                <div class="sm:col-span-2">
                                                                                    <label for="pkg-notes-{{ $pkg->id }}" class="form-label">Notas da embalagem (opcional)</label>
                                                                                    <input id="pkg-notes-{{ $pkg->id }}" type="text" name="notes" value="{{ $pkg->notes }}" maxlength="255" placeholder="Ex: Lote, farmácia, conservação no frio" class="input">
                                                                                </div>
                                                                            </div>

                                                                            <div class="flex justify-end gap-3 pt-2">
                                                                                <button type="button" data-modal-close class="btn btn-ghost">Cancelar</button>
                                                                                <button type="submit" class="btn btn-primary">Guardar instância</button>
                                                                            </div>
                                                                        </form>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <x-modal-confirm
                                                                :id="'delete-pkg-modal-' . $pkg->id"
                                                                title="Remover embalagem"
                                                                :message="'Tem a certeza que pretende remover ' . $pkg->displayLabel() . ' de ' . $medication->name . '?'"
                                                                :action="route('inventory.packages.destroy', [$medication, $pkg])"
                                                                method="DELETE"
                                                                confirm-label="Remover"
                                                                ajax-partial="inventory"
                                                            />
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                @if ($canManageMeds)
                                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-border-subtle/70 pt-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <button
                                                type="button"
                                                data-modal-open="add-pkg-modal-{{ $medication->id }}"
                                                class="btn btn-outline btn-sm"
                                            >
                                                + Adicionar embalagem
                                            </button>

                                            <button
                                                type="button"
                                                data-modal-open="edit-med-modal-{{ $medication->id }}"
                                                class="btn btn-ghost btn-sm"
                                            >
                                                Editar
                                            </button>
                                        </div>

                                        <button
                                            type="button"
                                            data-modal-open="delete-med-modal-{{ $medication->id }}"
                                            class="text-xs font-medium text-danger hover:underline"
                                        >
                                            Remover
                                        </button>
                                    </div>

                                    <!-- Add New Sealed Package Instance(s) Modal -->
                                    <div
                                        id="add-pkg-modal-{{ $medication->id }}"
                                        data-modal
                                        role="dialog"
                                        aria-modal="true"
                                        aria-labelledby="add-pkg-modal-{{ $medication->id }}-title"
                                        aria-hidden="true"
                                        class="fixed inset-0 z-50 hidden overflow-y-auto bg-ink/50 p-4 backdrop-blur-xs"
                                    >
                                        <div class="flex min-h-full items-center justify-center" data-modal-backdrop>
                                            <div data-modal-dialog class="w-full max-w-md rounded-2xl border border-border-subtle bg-surface p-6 shadow-xl">
                                                <div class="flex items-start justify-between gap-4 border-b border-border-subtle pb-3">
                                                    <div>
                                                        <h3 id="add-pkg-modal-{{ $medication->id }}-title" class="text-lg font-semibold text-ink">
                                                            Adicionar embalagem — {{ $medication->name }}
                                                        </h3>
                                                        <p class="mt-0.5 text-xs text-ink-muted">
                                                            Entra na fila como Por abrir até ser necessária.
                                                        </p>
                                                    </div>
                                                    <button type="button" data-modal-close class="rounded-lg p-1 text-sm font-semibold text-ink-muted hover:text-ink" aria-label="Fechar">✕</button>
                                                </div>

                                                <form
                                                    method="POST"
                                                    action="{{ route('inventory.packages.store', $medication) }}"
                                                    data-ajax-partial="inventory"
                                                    class="mt-4 space-y-4"
                                                >
                                                    @csrf
                                                    <div data-form-error class="hidden rounded-xl border border-danger-border bg-danger-bg px-3.5 py-2 text-xs font-medium text-danger"></div>

                                                    <div class="grid gap-3 sm:grid-cols-2">
                                                        <div>
                                                            <label for="add-pkg-type-{{ $medication->id }}" class="form-label">Tipo de embalagem</label>
                                                            <select id="add-pkg-type-{{ $medication->id }}" name="package_type" required class="input">
                                                                @foreach ($packageTypes as $pt)
                                                                    <option value="{{ $pt }}" @selected($medication->defaultPackageType() === $pt)>{{ ucfirst($pt) }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>

                                                        <div>
                                                            <label for="add-pkg-count-{{ $medication->id }}" class="form-label">N.º de embalagens</label>
                                                            <input id="add-pkg-count-{{ $medication->id }}" type="number" min="1" max="50" name="package_count" value="1" required class="input tabular-nums">
                                                        </div>

                                                        <div>
                                                            <label for="add-pkg-qty-{{ $medication->id }}" class="form-label">Quantidade ({{ $medication->unit_type }})</label>
                                                            <input id="add-pkg-qty-{{ $medication->id }}" type="number" step="0.01" min="0.01" name="initial_quantity" value="20" required class="input tabular-nums">
                                                        </div>

                                                        <div>
                                                            <label for="add-pkg-expiry-{{ $medication->id }}" class="form-label">Validade</label>
                                                            <input id="add-pkg-expiry-{{ $medication->id }}" type="date" name="expiry_date" value="{{ $medication->expiry_date?->toDateString() }}" class="input">
                                                        </div>

                                                        <div class="sm:col-span-2">
                                                            <label for="add-pkg-label-{{ $medication->id }}" class="form-label">Identificação (opcional)</label>
                                                            <input id="add-pkg-label-{{ $medication->id }}" type="text" name="label" maxlength="80" placeholder="Ex: Caixa farmácia, Frasco reserva" class="input">
                                                        </div>
                                                    </div>

                                                    <div class="flex justify-end gap-3 pt-2">
                                                        <button type="button" data-modal-close class="btn btn-ghost">Cancelar</button>
                                                        <button type="submit" class="btn btn-primary">Adicionar à fila</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <x-modal-confirm
                                        :id="'delete-med-modal-' . $medication->id"
                                        title="Remover medicamento"
                                        :message="'Tem a certeza que pretende remover ' . $medication->name . ' e todas as respetivas embalagens do inventário?'"
                                        :action="route('inventory.destroy', $medication)"
                                        method="DELETE"
                                        confirm-label="Remover"
                                        ajax-partial="inventory"
                                    />

                                    <!-- Full Edit Medication Definition Modal -->
                                    <div
                                        id="edit-med-modal-{{ $medication->id }}"
                                        data-modal
                                        role="dialog"
                                        aria-modal="true"
                                        aria-labelledby="edit-med-modal-{{ $medication->id }}-title"
                                        aria-hidden="true"
                                        class="fixed inset-0 z-50 hidden overflow-y-auto bg-ink/50 p-4 backdrop-blur-xs"
                                    >
                                        <div class="flex min-h-full items-center justify-center" data-modal-backdrop>
                                            <div data-modal-dialog class="w-full max-w-lg rounded-2xl border border-border-subtle bg-surface p-6 shadow-xl">
                                                <div class="flex items-start justify-between gap-4 border-b border-border-subtle pb-3">
                                                    <h3 id="edit-med-modal-{{ $medication->id }}-title" class="text-lg font-semibold text-ink">
                                                        Editar medicamento — {{ $medication->name }}
                                                    </h3>
                                                    <button type="button" data-modal-close class="rounded-lg p-1 text-sm font-semibold text-ink-muted hover:text-ink" aria-label="Fechar">✕</button>
                                                </div>

                                                <form
                                                    method="POST"
                                                    action="{{ route('inventory.update', $medication) }}"
                                                    data-ajax-partial="inventory"
                                                    class="mt-4 space-y-4"
                                                >
                                                    @csrf
                                                    @method('PATCH')
                                                    <div data-form-error class="hidden rounded-xl border border-danger-border bg-danger-bg px-3.5 py-2 text-xs font-medium text-danger"></div>

                                                    <div class="grid gap-3 sm:grid-cols-2">
                                                        <div class="sm:col-span-2">
                                                            <label for="edit-med-name-{{ $medication->id }}" class="form-label">Nome do medicamento</label>
                                                            <input id="edit-med-name-{{ $medication->id }}" type="text" name="name" value="{{ $medication->name }}" required class="input">
                                                        </div>

                                                        <div>
                                                            <label for="edit-med-dosage-{{ $medication->id }}" class="form-label">Dose por toma</label>
                                                            <input id="edit-med-dosage-{{ $medication->id }}" type="number" step="0.01" min="0.01" name="dosage_quantity" value="{{ $formatQty($medication->dosage_quantity) }}" required class="input tabular-nums">
                                                        </div>

                                                        <div>
                                                            <label for="edit-med-unit-{{ $medication->id }}" class="form-label">Unidade</label>
                                                            <select id="edit-med-unit-{{ $medication->id }}" name="unit_type" required class="input">
                                                                @foreach ($unitOptions as $unitOption)
                                                                    <option value="{{ $unitOption }}" @selected($medication->unit_type === $unitOption)>{{ ucfirst($unitOption) }}</option>
                                                                @endforeach
                                                                @if (! in_array($medication->unit_type, $unitOptions, true))
                                                                    <option value="{{ $medication->unit_type }}" selected>{{ ucfirst($medication->unit_type) }}</option>
                                                                @endif
                                                            </select>
                                                        </div>

                                                        <div>
                                                            <label for="edit-med-min-{{ $medication->id }}" class="form-label">Stock mínimo</label>
                                                            <input id="edit-med-min-{{ $medication->id }}" type="number" step="0.01" min="0" name="min_quantity" value="{{ $formatQty($medication->min_quantity) }}" required class="input tabular-nums">
                                                        </div>

                                                        <div>
                                                            <label for="edit-med-desc-{{ $medication->id }}" class="form-label">Descrição / notas</label>
                                                            <input id="edit-med-desc-{{ $medication->id }}" type="text" name="description" value="{{ $medication->description }}" maxlength="255" class="input">
                                                        </div>
                                                    </div>

                                                    <div class="flex justify-end gap-3 pt-2">
                                                        <button type="button" data-modal-close class="btn btn-ghost">Cancelar</button>
                                                        <button type="submit" class="btn btn-primary">Guardar alterações</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Panel: Regimes -->
            <div data-tab-panel="regimes" class="{{ $activeTab === 'regimes' ? '' : 'hidden' }} space-y-4">
                @if ($schedules->isEmpty())
                    <x-empty-state
                        title="Sem regimes configurados"
                        description="Crie um regime de horários para agendar automaticamente as tomas diárias."
                    >
                        @if ($canManageSchedules)
                            <x-slot:action>
                                <button type="button" data-modal-open="create-schedule-modal" class="btn btn-primary">
                                    + Novo regime
                                </button>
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
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button
                                            type="button"
                                            data-modal-open="edit-schedule-modal-{{ $schedule->id }}"
                                            class="btn btn-outline btn-sm"
                                        >
                                            Editar
                                        </button>

                                        <form method="POST" action="{{ route('schedules.update', $schedule) }}" data-ajax-partial="inventory">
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

                                        <!-- Edit Schedule Modal -->
                                        <div
                                            id="edit-schedule-modal-{{ $schedule->id }}"
                                            data-modal
                                            role="dialog"
                                            aria-modal="true"
                                            aria-labelledby="edit-schedule-modal-{{ $schedule->id }}-title"
                                            aria-hidden="true"
                                            class="fixed inset-0 z-50 hidden overflow-y-auto bg-ink/50 p-4 backdrop-blur-xs"
                                        >
                                            <div class="flex min-h-full items-center justify-center" data-modal-backdrop>
                                                <div data-modal-dialog class="w-full max-w-lg rounded-2xl border border-border-subtle bg-surface p-6 shadow-xl">
                                                    <div class="flex items-start justify-between gap-4 border-b border-border-subtle pb-3">
                                                        <h3 id="edit-schedule-modal-{{ $schedule->id }}-title" class="text-lg font-semibold text-ink">
                                                            Editar regime — {{ $schedule->label ?: 'Regime #' . $schedule->id }}
                                                        </h3>
                                                        <button type="button" data-modal-close class="rounded-lg p-1 text-sm font-semibold text-ink-muted hover:text-ink" aria-label="Fechar">✕</button>
                                                    </div>

                                                    <form method="POST" action="{{ route('schedules.update', $schedule) }}" data-ajax-partial="inventory" class="mt-4 space-y-4">
                                                        @csrf
                                                        @method('PATCH')
                                                        <div data-form-error class="hidden rounded-xl border border-danger-border bg-danger-bg px-3.5 py-2 text-xs font-medium text-danger"></div>

                                                        <div>
                                                            <label for="edit-sched-label-{{ $schedule->id }}" class="form-label">Nome do regime</label>
                                                            <input id="edit-sched-label-{{ $schedule->id }}" type="text" name="label" value="{{ $schedule->label }}" maxlength="100" class="input">
                                                        </div>

                                                        @if ($medications->isNotEmpty())
                                                            <div>
                                                                <span class="form-label">Medicamentos incluídos</span>
                                                                @php $attachedIds = $schedule->medications->pluck('id')->all(); @endphp
                                                                <div class="grid max-h-40 gap-2 overflow-y-auto sm:grid-cols-2">
                                                                    @foreach ($medications as $medOption)
                                                                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-border-subtle p-2.5 text-xs hover:bg-canvas">
                                                                            <input
                                                                                type="checkbox"
                                                                                name="medication_ids[]"
                                                                                value="{{ $medOption->id }}"
                                                                                @checked(in_array($medOption->id, $attachedIds, true))
                                                                                class="h-4 w-4 rounded border-border text-brand focus:ring-brand"
                                                                            >
                                                                            <span class="truncate font-medium text-ink">{{ $medOption->name }}</span>
                                                                        </label>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @endif

                                                        <div>
                                                            <span class="form-label">Dias da semana</span>
                                                            @php $schedDays = array_map('intval', $schedule->week_days ?? []); @endphp
                                                            <div class="flex flex-wrap gap-1.5">
                                                                @foreach ($dayLabels as $dayIndex => $dayLabel)
                                                                    <label class="cursor-pointer">
                                                                        <input
                                                                            type="checkbox"
                                                                            name="week_days[]"
                                                                            value="{{ $dayIndex }}"
                                                                            class="peer sr-only"
                                                                            @checked(in_array($dayIndex, $schedDays, true))
                                                                        >
                                                                        <span class="inline-flex min-h-[34px] items-center rounded-full border border-border px-3 py-1 text-xs font-semibold text-ink-muted peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white">
                                                                            {{ $dayLabel }}
                                                                        </span>
                                                                    </label>
                                                                @endforeach
                                                            </div>
                                                        </div>

                                                        <div class="grid gap-3 sm:grid-cols-3">
                                                            <div>
                                                                <label for="edit-sched-times-{{ $schedule->id }}" class="form-label">Horários</label>
                                                                <input id="edit-sched-times-{{ $schedule->id }}" type="text" name="times_to_take" value="{{ implode(', ', $schedule->times_to_take ?? []) }}" required class="input tabular-nums">
                                                            </div>
                                                            <div>
                                                                <label for="edit-sched-start-{{ $schedule->id }}" class="form-label">Início</label>
                                                                <input id="edit-sched-start-{{ $schedule->id }}" type="date" name="start_date" value="{{ $schedule->start_date?->toDateString() }}" class="input">
                                                            </div>
                                                            <div>
                                                                <label for="edit-sched-end-{{ $schedule->id }}" class="form-label">Fim</label>
                                                                <input id="edit-sched-end-{{ $schedule->id }}" type="date" name="end_date" value="{{ $schedule->end_date?->toDateString() }}" class="input">
                                                            </div>
                                                        </div>

                                                        <div class="flex justify-end gap-3 pt-2">
                                                            <button type="button" data-modal-close class="btn btn-ghost">Cancelar</button>
                                                            <button type="submit" class="btn btn-primary">Guardar regime</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <x-modal-confirm
                                            :id="'delete-schedule-modal-' . $schedule->id"
                                            title="Eliminar regime"
                                            message="Tem a certeza que pretende eliminar este regime de medicação?"
                                            :action="route('schedules.destroy', $schedule)"
                                            method="DELETE"
                                            confirm-label="Eliminar"
                                            ajax-partial="inventory"
                                        />
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($canManageMeds)
                <!-- In-Page Create Medication Modal (never asks opened_at; creates sealed physical instances!) -->
                <div
                    id="create-med-modal"
                    data-modal
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="create-med-modal-title"
                    aria-hidden="true"
                    class="fixed inset-0 z-50 hidden overflow-y-auto bg-ink/50 p-4 backdrop-blur-xs"
                >
                    <div class="flex min-h-full items-center justify-center" data-modal-backdrop>
                        <div data-modal-dialog class="w-full max-w-2xl rounded-2xl border border-border-subtle bg-surface p-6 shadow-xl">
                            <div class="flex items-start justify-between gap-4 border-b border-border-subtle pb-3">
                                <div>
                                    <h3 id="create-med-modal-title" class="text-lg font-semibold text-ink">Adicionar medicamento</h3>
                                    <p class="mt-0.5 text-xs text-ink-muted">
                                        As embalagens entram como Por abrir e abrem automaticamente quando o regime começar (1 ano sólidos / 3 meses líquidos, cremes e colírios).
                                    </p>
                                </div>
                                <button type="button" data-modal-close class="rounded-lg p-1 text-sm font-semibold text-ink-muted hover:text-ink" aria-label="Fechar">✕</button>
                            </div>

                            <form
                                method="POST"
                                action="{{ route('inventory.store') }}"
                                data-ajax-partial="inventory"
                                class="mt-4 space-y-4"
                            >
                                @csrf
                                <div data-form-error class="hidden rounded-xl border border-danger-border bg-danger-bg px-3.5 py-2 text-xs font-medium text-danger"></div>

                                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    <div class="sm:col-span-2">
                                        <label for="modal-med-name" class="form-label">Nome do medicamento</label>
                                        <input id="modal-med-name" type="text" name="name" required placeholder="Ex: Ben-u-ron 1000 mg" class="input">
                                    </div>

                                    <div>
                                        <label for="modal-med-unit" class="form-label">Tipo de unidade</label>
                                        <select id="modal-med-unit" name="unit_type" required class="input">
                                            @foreach ($unitOptions as $unitOption)
                                                <option value="{{ $unitOption }}">{{ ucfirst($unitOption) }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label for="modal-med-pkg-type" class="form-label">Tipo de embalagem</label>
                                        <select id="modal-med-pkg-type" name="package_type" class="input">
                                            @foreach ($packageTypes as $pt)
                                                <option value="{{ $pt }}">{{ ucfirst($pt) }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label for="modal-med-pkg-count" class="form-label">N.º de embalagens</label>
                                        <input id="modal-med-pkg-count" type="number" min="1" max="50" name="package_count" value="1" required class="input tabular-nums">
                                    </div>

                                    <div>
                                        <label for="modal-med-pkg-qty" class="form-label">Qtd. por embalagem</label>
                                        <input id="modal-med-pkg-qty" type="number" step="0.01" min="0" name="quantity_per_package" value="20" required class="input tabular-nums">
                                    </div>

                                    <div>
                                        <label for="modal-med-dosage" class="form-label">Dose por toma</label>
                                        <input id="modal-med-dosage" type="number" step="0.01" min="0.01" name="dosage_quantity" value="1" required class="input tabular-nums">
                                    </div>

                                    <div>
                                        <label for="modal-med-min" class="form-label">Quantidade mínima</label>
                                        <input id="modal-med-min" type="number" step="0.01" min="0" name="min_quantity" value="5" required class="input tabular-nums">
                                    </div>

                                    <div>
                                        <label for="modal-med-expiry" class="form-label">Validade</label>
                                        <input id="modal-med-expiry" type="date" name="expiry_date" class="input">
                                    </div>

                                    <div class="sm:col-span-2 lg:col-span-3">
                                        <label for="modal-med-desc" class="form-label">Descrição / notas (opcional)</label>
                                        <input id="modal-med-desc" type="text" name="description" maxlength="255" placeholder="Ex: Tomar após o pequeno-almoço" class="input">
                                    </div>
                                </div>

                                <div class="space-y-3 border-t border-border-subtle pt-3">
                                    <p class="text-xs font-semibold text-ink">Horário de toma inicial (opcional)</p>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($dayLabels as $dayIndex => $dayLabel)
                                            <label class="cursor-pointer">
                                                <input type="checkbox" name="week_days[]" value="{{ $dayIndex }}" checked class="peer sr-only">
                                                <span class="inline-flex min-h-[32px] items-center rounded-full border border-border px-2.5 py-1 text-xs font-semibold text-ink-muted peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white">
                                                    {{ $dayLabel }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="modal-med-times" class="form-label">Horários (ex: 08:30, 20:30)</label>
                                            <input id="modal-med-times" type="text" name="times_to_take" placeholder="Deixe vazio para criar sem regime" class="input tabular-nums">
                                        </div>
                                        <div>
                                            <label for="modal-med-start" class="form-label">Data de início</label>
                                            <input id="modal-med-start" type="date" name="start_date" value="{{ now()->toDateString() }}" min="{{ now()->toDateString() }}" class="input">
                                        </div>
                                    </div>
                                </div>

                                <div class="flex justify-end gap-3 border-t border-border-subtle pt-3">
                                    <button type="button" data-modal-close class="btn btn-ghost">Cancelar</button>
                                    <button type="submit" class="btn btn-primary">Guardar medicamento</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            @if ($canManageSchedules)
                <!-- In-Page Create Schedule Modal (with inline quick-add medication!) -->
                <div
                    id="create-schedule-modal"
                    data-modal
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="create-schedule-modal-title"
                    aria-hidden="true"
                    class="fixed inset-0 z-50 hidden overflow-y-auto bg-ink/50 p-4 backdrop-blur-xs"
                >
                    <div class="flex min-h-full items-center justify-center" data-modal-backdrop>
                        <div data-modal-dialog class="w-full max-w-2xl rounded-2xl border border-border-subtle bg-surface p-6 shadow-xl">
                            <div class="flex items-start justify-between gap-4 border-b border-border-subtle pb-3">
                                <div>
                                    <h3 id="create-schedule-modal-title" class="text-lg font-semibold text-ink">Novo regime</h3>
                                    <p class="mt-0.5 text-xs text-ink-muted">Crie um regime de medicação sem sair da página.</p>
                                </div>
                                <button type="button" data-modal-close class="rounded-lg p-1 text-sm font-semibold text-ink-muted hover:text-ink" aria-label="Fechar">✕</button>
                            </div>

                            <form method="POST" action="{{ route('schedules.store') }}" data-ajax-partial="inventory" data-ajax-tab="regimes" class="mt-4 space-y-4">
                                @csrf
                                <div data-form-error class="hidden rounded-xl border border-danger-border bg-danger-bg px-3.5 py-2 text-xs font-medium text-danger"></div>

                                <div>
                                    <label for="modal-sched-label" class="form-label">Nome do regime (opcional)</label>
                                    <input id="modal-sched-label" type="text" name="label" placeholder="Ex: Medicação da manhã" class="input">
                                </div>

                                <div>
                                    <div class="mb-2 flex items-center justify-between gap-2">
                                        <span class="form-label mb-0">Medicamentos incluídos</span>
                                        <button type="button" data-toggle-inline-med class="text-xs font-semibold text-brand hover:underline">
                                            + Novo medicamento aqui
                                        </button>
                                    </div>

                                    <!-- Collapsible inline quick-add medication right inside the schedule modal -->
                                    <div
                                        data-inline-med-box
                                        data-inline-med-url="{{ route('inventory.store') }}"
                                        class="hidden mb-3 space-y-3 rounded-xl border border-brand/30 bg-brand-soft/40 p-3.5"
                                    >
                                        <p class="text-xs font-semibold text-brand">Registar medicamento rapidamente (mantém o regime preenchido)</p>
                                        <div data-inline-med-error class="hidden text-xs font-medium text-danger"></div>
                                        <div class="grid gap-2.5 sm:grid-cols-3">
                                            <input type="text" data-inline-field="name" placeholder="Nome (ex: Aspirina)" class="input py-1.5 text-xs sm:col-span-2">
                                            <select data-inline-field="unit_type" class="input py-1.5 text-xs">
                                                @foreach ($unitOptions as $unitOption)
                                                    <option value="{{ $unitOption }}">{{ ucfirst($unitOption) }}</option>
                                                @endforeach
                                            </select>
                                            <select data-inline-field="package_type" class="input py-1.5 text-xs">
                                                @foreach ($packageTypes as $pt)
                                                    <option value="{{ $pt }}">{{ ucfirst($pt) }}</option>
                                                @endforeach
                                            </select>
                                            <input type="number" min="1" max="50" value="1" data-inline-field="package_count" placeholder="Embalagens" class="input py-1.5 text-xs tabular-nums">
                                            <input type="number" step="0.01" min="0" value="20" data-inline-field="quantity_per_package" placeholder="Qtd./emb." class="input py-1.5 text-xs tabular-nums">
                                            <input type="number" step="0.01" min="0.01" value="1" data-inline-field="dosage_quantity" placeholder="Dose" class="input py-1.5 text-xs tabular-nums">
                                            <input type="number" step="0.01" min="0" value="5" data-inline-field="min_quantity" placeholder="Mínimo" class="input py-1.5 text-xs tabular-nums">
                                        </div>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" data-toggle-inline-med class="btn btn-ghost btn-sm">Cancelar</button>
                                            <button type="button" data-submit-inline-med class="btn btn-primary btn-sm">Adicionar à lista</button>
                                        </div>
                                    </div>

                                    <p data-schedule-meds-empty class="{{ $medications->isEmpty() ? '' : 'hidden' }} rounded-xl border border-dashed border-border bg-canvas px-3 py-2.5 text-xs text-ink-muted">
                                        Sem medicamentos no inventário. Clique em "+ Novo medicamento aqui" acima para adicionar sem sair.
                                    </p>

                                    <div data-schedule-meds-grid class="grid max-h-44 gap-2 overflow-y-auto sm:grid-cols-2">
                                        @foreach ($medications as $medOption)
                                            <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-border-subtle p-2.5 text-xs hover:bg-canvas">
                                                <input type="checkbox" name="medication_ids[]" value="{{ $medOption->id }}" class="h-4 w-4 rounded border-border text-brand focus:ring-brand">
                                                <span class="min-w-0 flex-1">
                                                    <span class="block truncate font-semibold text-ink">{{ $medOption->name }}</span>
                                                    <span class="block text-[11px] text-ink-muted">Dose: {{ $formatQty($medOption->dosage_quantity) }} {{ $medOption->unit_type }}</span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <div>
                                    <span class="form-label">Dias da semana</span>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($dayLabels as $dayIndex => $dayLabel)
                                            <label class="cursor-pointer">
                                                <input type="checkbox" name="week_days[]" value="{{ $dayIndex }}" checked class="peer sr-only">
                                                <span class="inline-flex min-h-[34px] items-center rounded-full border border-border px-3 py-1 text-xs font-semibold text-ink-muted peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white">
                                                    {{ $dayLabel }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-3">
                                    <div>
                                        <label for="modal-sched-times" class="form-label">Horários (HH:MM)</label>
                                        <input id="modal-sched-times" type="text" name="times_to_take" value="08:30" required class="input tabular-nums">
                                    </div>
                                    <div>
                                        <label for="modal-sched-start" class="form-label">Data de início</label>
                                        <input id="modal-sched-start" type="date" name="start_date" value="{{ now()->toDateString() }}" min="{{ now()->toDateString() }}" required class="input">
                                    </div>
                                    <div>
                                        <label for="modal-sched-end" class="form-label">Data de fim (opcional)</label>
                                        <input id="modal-sched-end" type="date" name="end_date" class="input">
                                    </div>
                                </div>

                                <div class="flex justify-end gap-3 border-t border-border-subtle pt-3">
                                    <button type="button" data-modal-close class="btn btn-ghost">Cancelar</button>
                                    <button type="submit" class="btn btn-primary">Guardar regime</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        @endif
    </div>
</x-layouts.app>
