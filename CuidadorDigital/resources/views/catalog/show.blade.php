@extends('layouts.app')

@section('title', $equipment->name . ' — Catálogo — Alugueres Construção Civil Lda.')

@section('content')
    @php
        $currentAdmin = auth('admin')->user();
        $currentClient = auth('client')->user();
        $spec = $equipment->specification;

        $slug = \Illuminate\Support\Str::slug($equipment->category?->name ?? 'default');
        $iconPath = file_exists(public_path("images/categories/{$slug}.svg"))
            ? asset("images/categories/{$slug}.svg")
            : asset('images/categories/default.svg');

        $breadcrumbs = [
            ['label' => 'Início', 'href' => route('home')],
            ['label' => 'Catálogo', 'href' => route('catalog.index')],
        ];

        if ($equipment->category) {
            $breadcrumbs[] = [
                'label' => $equipment->category->name,
                'href' => route('catalog.category', $equipment->category),
            ];
        }

        $breadcrumbs[] = ['label' => $equipment->name];

        $canManageInventory = $currentAdmin?->can('admin.manage-inventory') ?? false;
    @endphp

    <x-breadcrumbs :items="$breadcrumbs" />

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
        {{-- Left 2 Columns: Visual, Summary, Specs, Unavailability, Admin History --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Equipment Hero Card --}}
            <div class="card overflow-hidden">
                <div class="grid grid-cols-1 md:grid-cols-5">
                    <div class="relative flex min-h-56 items-center justify-center border-b border-stone-200 bg-accent-100 p-8 md:col-span-2 md:border-b-0 md:border-r">
                        <img
                            src="{{ $iconPath }}"
                            alt=""
                            class="h-28 w-28 object-contain opacity-90"
                        >
                        <div class="absolute left-3 top-3">
                            <x-badge :status="$currentStatus" />
                        </div>
                    </div>

                    <div class="flex flex-col justify-between p-6 md:col-span-3">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-bold uppercase tracking-widest text-brand-700">
                                    {{ $equipment->category?->name ?? 'Equipamento' }}
                                </p>
                                <span class="font-mono text-xs font-semibold text-ink-muted">
                                    PIN #{{ $equipment->pin }}
                                </span>
                            </div>

                            <h1 class="mt-2 font-display text-2xl font-bold tracking-tight text-ink sm:text-3xl">
                                {{ $equipment->name }}
                            </h1>

                            @if ($spec?->brand)
                                <p class="mt-1 text-sm font-medium text-ink-muted">
                                    Marca: <span class="text-ink">{{ $spec->brand }}</span>
                                </p>
                            @endif

                            @if ($equipment->description || $spec?->description)
                                <p class="mt-4 text-sm leading-relaxed text-ink-muted">
                                    {{ $equipment->description ?: $spec->description }}
                                </p>
                            @endif
                        </div>

                        <div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-stone-200 pt-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                                    Armazém atual
                                </p>
                                <p class="mt-0.5 text-sm font-semibold text-ink">
                                    {{ $equipment->location?->name ?? $equipment->location?->address ?? 'Não definido' }}
                                </p>
                                @if ($equipment->location?->name && $equipment->location?->address)
                                    <p class="text-xs text-ink-muted">
                                        {{ $equipment->location->address }}
                                        @if ($equipment->location->postal_code)
                                            · {{ $equipment->location->postal_code }}
                                        @endif
                                    </p>
                                @endif
                            </div>

                            @if ($canManageInventory)
                                <a
                                    href="{{ route('admin.equipment.edit', $equipment) }}"
                                    class="btn btn-secondary btn-sm"
                                >
                                    Editar
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Specification Table --}}
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">
                        Especificações técnicas
                    </h2>
                </x-slot:header>

                <dl class="divide-y divide-stone-200 text-sm">
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Modelo</dt>
                        <dd class="text-ink sm:col-span-2">{{ $spec?->name ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Marca</dt>
                        <dd class="text-ink sm:col-span-2">{{ $spec?->brand ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">PIN / Código de catálogo</dt>
                        <dd class="font-mono text-ink sm:col-span-2">
                            #{{ $equipment->pin }} / {{ $equipment->cat_code }}
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Peso</dt>
                        <dd class="text-ink sm:col-span-2">
                            {{ $spec?->weight !== null ? number_format((float) $spec->weight, 2, ',', '.') . ' kg' : '—' }}
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Dimensões</dt>
                        <dd class="text-ink sm:col-span-2">{{ $spec?->dimension ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Tipo de consumo</dt>
                        <dd class="text-ink sm:col-span-2">{{ $spec?->consumption_type ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                        <dt class="font-semibold text-ink-muted">Data de aquisição</dt>
                        <dd class="text-ink sm:col-span-2">
                            {{ $equipment->acquired_date?->format('d/m/Y') ?? '—' }}
                        </dd>
                    </div>
                    @if ($spec?->description)
                        <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                            <dt class="font-semibold text-ink-muted">Descrição técnica</dt>
                            <dd class="text-ink sm:col-span-2">{{ $spec->description }}</dd>
                        </div>
                    @endif
                </dl>
            </x-card>

            {{-- Upcoming Unavailable Periods (dates only, never client names) --}}
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">
                        Períodos indisponíveis
                    </h2>
                </x-slot:header>

                @if ($upcomingUnavailable->isNotEmpty())
                    <ul class="divide-y divide-stone-200 text-sm">
                        @foreach ($upcomingUnavailable as $period)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                                <span class="font-medium text-ink">
                                    {{ $period['start']->format('d/m/Y') }}
                                    —
                                    {{ $period['end'] ? $period['end']->format('d/m/Y') : 'Sem data prevista de fim' }}
                                </span>
                                <x-badge
                                    :status="$period['type'] === 'maintenance' ? 'maintenance' : 'reserved'"
                                    :label="$period['label']"
                                />
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-ink-muted">
                        Este equipamento não tem indisponibilidades agendadas a partir de hoje.
                    </p>
                @endif
            </x-card>

            {{-- Admin-only Equipment History (RF04) --}}
            @if ($currentAdmin)
                @include('partials.equipment-history')
            @endif
        </div>

        {{-- Right Column: Price Box & Rent Panel (hidden for admins) --}}
        <aside class="space-y-6 lg:col-span-1">
            {{-- Price Box --}}
            <x-card>
                <x-slot:header>
                    <h2 class="font-display text-lg font-bold text-ink">
                        Tarifário
                    </h2>
                </x-slot:header>

                <div class="space-y-3">
                    <div class="flex items-baseline justify-between border-b border-stone-200 pb-3">
                        <span class="text-sm font-medium text-ink-muted">Diário</span>
                        <span class="font-display text-2xl font-bold text-ink">
                            <x-price :amount="$dailyPrice" suffix="/dia" />
                        </span>
                    </div>

                    <div class="flex items-baseline justify-between border-b border-stone-200 pb-3">
                        <div>
                            <span class="text-sm font-medium text-ink-muted">Semanal</span>
                            <span class="ml-1 text-xs font-semibold text-brand-700">(-10%)</span>
                        </div>
                        <span class="font-display text-lg font-bold text-ink">
                            <x-price :amount="$weeklyPrice" />
                        </span>
                    </div>

                    <div class="flex items-baseline justify-between">
                        <div>
                            <span class="text-sm font-medium text-ink-muted">Mensal</span>
                            <span class="ml-1 text-xs font-semibold text-brand-700">(-25%)</span>
                        </div>
                        <span class="font-display text-lg font-bold text-ink">
                            <x-price :amount="$monthlyPrice" />
                        </span>
                    </div>
                </div>

                <x-slot:footer>
                    <p class="text-xs text-ink-muted">
                        Valores sem transporte. A taxa de entrega é calculada no checkout consoante a distância ao estaleiro.
                    </p>
                </x-slot:footer>
            </x-card>

            {{-- Rent Panel: Guests & Clients ONLY (Admins cannot rent) --}}
            @unless ($currentAdmin)
                <x-card>
                    <x-slot:header>
                        <h2 class="font-display text-lg font-bold text-ink">
                            Alugar equipamento
                        </h2>
                    </x-slot:header>

                    {{-- Check availability form (GET) --}}
                    <form action="{{ route('catalog.show', $equipment) }}" method="GET" class="space-y-4">
                        <div>
                            <label for="rent-from" class="form-label">Data de início <span class="text-status-overdue" aria-hidden="true">*</span></label>
                            <input
                                id="rent-from"
                                name="from"
                                type="date"
                                min="{{ now()->toDateString() }}"
                                value="{{ old('from', $from) }}"
                                required
                                data-sync-target="#cart-add-from"
                                data-min-target="#rent-until"
                                @error('from') aria-invalid="true" aria-describedby="rent-from-error" @enderror
                                class="input mt-1.5 @error('from') input-error @enderror"
                            >
                            @error('from')<p id="rent-from-error" class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="rent-until" class="form-label">Data de devolução <span class="text-status-overdue" aria-hidden="true">*</span></label>
                            <input
                                id="rent-until"
                                name="until"
                                type="date"
                                min="{{ old('from', $from) ?: now()->toDateString() }}"
                                value="{{ old('until', $until) }}"
                                required
                                data-sync-target="#cart-add-until"
                                @error('until') aria-invalid="true" aria-describedby="rent-until-error" @enderror
                                class="input mt-1.5 @error('until') input-error @enderror"
                            >
                            @error('until')<p id="rent-until-error" class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <button type="submit" class="btn btn-secondary w-full">
                            Verificar disponibilidade
                        </button>
                    </form>

                    {{-- Availability check feedback & estimate --}}
                    @if ($checkedAvailability !== null)
                        <div class="mt-5 border-t border-stone-200 pt-4">
                            @if ($checkedAvailability && $quote)
                                <x-alert type="success" :dismissible="false">
                                    Disponível de {{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} a {{ \Carbon\Carbon::parse($until)->format('d/m/Y') }}.
                                </x-alert>

                                <dl class="mt-4 space-y-2 border border-stone-200 bg-accent-50 p-4 text-sm">
                                    <div class="flex justify-between">
                                        <dt class="text-ink-muted">Duração</dt>
                                        <dd class="font-semibold text-ink">
                                            {{ $quote->days }} {{ $quote->days === 1 ? 'dia' : 'dias' }}
                                        </dd>
                                    </div>
                                    <div class="flex justify-between">
                                        <dt class="text-ink-muted">Subtotal</dt>
                                        <dd class="font-medium text-ink">
                                            <x-price :amount="$quote->subtotal" />
                                        </dd>
                                    </div>
                                    @if ($quote->discount > 0)
                                        <div class="flex justify-between text-status-returned">
                                            <dt>Desconto de duração</dt>
                                            <dd class="font-semibold">
                                                -<x-price :amount="$quote->discount" />
                                            </dd>
                                        </div>
                                    @endif
                                    <div class="flex justify-between border-t border-stone-200 pt-2 font-display text-base font-bold text-ink">
                                        <dt>Estimativa (sem entrega)</dt>
                                        <dd>
                                            <x-price :amount="$quote->total" />
                                        </dd>
                                    </div>
                                </dl>
                            @else
                                <x-alert type="error" :dismissible="false">
                                    Indisponível para o período selecionado ({{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} a {{ \Carbon\Carbon::parse($until)->format('d/m/Y') }}).
                                </x-alert>
                            @endif
                        </div>
                    @endif

                    {{-- Primary CTA: Login for Guest, Add to Cart for Client --}}
                    <div class="mt-5 border-t border-stone-200 pt-4">
                        @if ($currentClient)
                            <form
                                action="{{ route('cart.add', $equipment) }}"
                                method="POST"
                            >
                                @csrf
                                <input type="hidden" id="cart-add-from" name="from" value="{{ old('from', $from) }}">
                                <input type="hidden" id="cart-add-until" name="until" value="{{ old('until', $until) }}">

                                <button
                                    type="submit"
                                    @disabled($checkedAvailability === false)
                                    class="btn btn-primary btn-lg w-full"
                                >
                                    Adicionar ao carrinho
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-primary btn-lg w-full">
                                Entrar para alugar
                            </a>
                            <p class="mt-2 text-center text-xs text-ink-muted">
                                Inicie sessão como cliente para reservar este equipamento.
                            </p>
                        @endif
                    </div>
                </x-card>
            @else
                <x-card>
                    <x-slot:header>
                        <h2 class="font-display text-base font-bold text-ink">
                            Vista de administração
                        </h2>
                    </x-slot:header>
                    <p class="text-sm text-ink-muted">
                        Está autenticado como administrador. As contas de administração não podem efetuar alugueres.
                    </p>
                    @if ($canManageInventory)
                        <div class="mt-4">
                            <a
                                href="{{ route('admin.equipment.edit', $equipment) }}"
                                class="btn btn-secondary w-full"
                            >
                                Editar equipamento
                            </a>
                        </div>
                    @endif
                </x-card>
            @endunless
        </aside>
    </div>
@endsection
