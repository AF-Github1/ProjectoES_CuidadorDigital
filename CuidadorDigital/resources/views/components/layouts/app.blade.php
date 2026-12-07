@props([
    'title' => 'Cuidador Digital',
])

@php
    use App\Enums\NotificationStatus;
    use App\Enums\NucleusPermission;
    use App\Models\Nucleus;

    $user = auth()->user();
    $firstName = $user ? \Illuminate\Support\Str::before($user->name, ' ') : '';
    $resolvedNucleus = request()->attributes->get('current_nucleus');
    if (! $resolvedNucleus instanceof Nucleus && $user) {
        $sessionId = session('active_nucleus_id');
        if ($sessionId) {
            $resolvedNucleus = $user->nuclei()->where('nuclei.id', $sessionId)->first();
        } elseif ($user->isPatient()) {
            $resolvedNucleus = $user->nuclei()->orderBy('nuclei.id')->first();
        }
    }

    $currentMembership = ($user && $resolvedNucleus) ? $user->membershipFor($resolvedNucleus) : null;
    $isBasicPatient = $user && $user->isPatient() && $currentMembership?->permission === NucleusPermission::Basic;
    $isSuperAdmin = $user && $resolvedNucleus && $user->isSuperAdminOf($resolvedNucleus);
    $isCaregiverWithoutActiveNucleus = $user && $user->isCaregiver() && ! $resolvedNucleus;

    $shellNucleusId = $resolvedNucleus?->id;
    $shellUnreadCount = $resolvedNucleus
        ? $resolvedNucleus->notifications()->where('status', NotificationStatus::Unread->value)->count()
        : 0;
    $shellLiveStateUrl = $shellNucleusId ? route('nuclei.live-state', ['nucleus' => $shellNucleusId], false) : null;
    $pusherKey = config('broadcasting.default') === 'pusher' ? config('broadcasting.connections.pusher.key') : null;
    $pusherCluster = config('broadcasting.default') === 'pusher' ? config('broadcasting.connections.pusher.options.cluster') : null;

    if ($isCaregiverWithoutActiveNucleus) {
        $navItems = [
            [
                'label' => 'Meus Núcleos',
                'route' => 'nuclei.index',
                'active' => request()->routeIs('nuclei.index', 'home'),
                'icon' => 'nuclei',
            ],
            [
                'label' => 'Perfil',
                'route' => 'settings.profile.edit',
                'active' => request()->routeIs('settings.profile.*'),
                'icon' => 'settings',
            ],
        ];
    } else {
        $navItems = [
            [
                'label' => 'Início',
                'route' => 'home',
                'active' => request()->routeIs('home'),
                'icon' => 'home',
            ],
            [
                'label' => 'Dashboard',
                'route' => 'dashboard.index',
                'active' => request()->routeIs('dashboard.*', 'notifications.*', 'locations.*', 'metrics.*'),
                'icon' => 'chart',
                'badge' => true,
            ],
            [
                'label' => 'Inventário',
                'route' => 'inventory.index',
                'active' => request()->routeIs('inventory.*', 'medications.*', 'schedules.*'),
                'icon' => 'box',
            ],
        ];

        if (! $isBasicPatient) {
            $navItems[] = [
                'label' => 'Definições',
                'route' => 'settings.index',
                'active' => request()->routeIs('settings.*', 'nuclei.*') && ! request()->routeIs('nuclei.index', 'settings.patient-account.*'),
                'icon' => 'settings',
            ];
        }
    }

    $mobileGridCols = match (count($navItems)) {
        2 => 'grid-cols-2',
        3 => 'grid-cols-3',
        default => 'grid-cols-4',
    };
@endphp

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0F766E">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>{{ $title }} — Cuidador Digital</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="min-h-screen bg-canvas text-ink"
    @if ($shellLiveStateUrl)
        data-nucleus-id="{{ $shellNucleusId }}"
        data-live-state-url="{{ $shellLiveStateUrl }}"
    @endif
    @if ($pusherKey)
        data-pusher-key="{{ $pusherKey }}"
        data-pusher-cluster="{{ $pusherCluster }}"
    @endif
>
    <!-- Live Toast Notification Stack -->
    <div id="live-toast-container" class="pointer-events-none fixed right-4 bottom-20 z-50 flex w-full max-w-sm flex-col gap-2 lg:bottom-6"></div>
    <div class="flex min-h-screen">
        <!-- Desktop Sidebar -->
        <aside class="hidden lg:fixed lg:inset-y-0 lg:left-0 lg:flex lg:w-60 lg:flex-col lg:border-r lg:border-border-subtle lg:bg-surface">
            <div class="flex items-center gap-3 px-5 py-6">
                <x-logo class="h-8 w-8 shrink-0" />
                <span class="text-base font-bold tracking-tight text-ink">Cuidador Digital</span>
            </div>

            @if ($user && $user->isCaregiver() && $resolvedNucleus)
                <div class="px-3 pb-2">
                    <a
                        href="{{ route('nuclei.index') }}"
                        @class([
                            'flex items-center gap-2 rounded-xl border px-3 py-2 text-xs font-semibold transition-colors',
                            'border-brand bg-brand-soft text-brand' => request()->routeIs('nuclei.index'),
                            'border-border-subtle bg-canvas text-ink-muted hover:text-ink' => ! request()->routeIs('nuclei.index'),
                        ])
                    >
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>&larr; Meus Núcleos</span>
                    </a>
                </div>
            @endif

            <nav aria-label="Navegação principal" class="flex-1 space-y-1.5 px-3 py-2">
                @foreach ($navItems as $item)
                    <a
                        href="{{ route($item['route']) }}"
                        @class([
                            'flex items-center gap-3 rounded-xl border px-3.5 py-2.5 text-sm font-semibold transition-colors',
                            'border-brand bg-brand-soft text-brand shadow-xs' => $item['active'],
                            'border-transparent text-ink-muted hover:bg-canvas hover:text-ink' => ! $item['active'],
                        ])
                        @if ($item['active']) aria-current="page" @endif
                    >
                        @switch($item['icon'])
                            @case('home')
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>
                                @break
                            @case('nuclei')
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                @break
                            @case('chart')
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                                @break
                            @case('box')
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                </svg>
                                @break
                            @case('settings')
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                @break
                        @endswitch
                        <span class="flex-1">{{ $item['label'] }}</span>
                        @if (! empty($item['badge']))
                            <span
                                data-unread-badge
                                class="{{ $shellUnreadCount > 0 ? '' : 'hidden' }} inline-flex min-w-[20px] items-center justify-center rounded-full bg-danger px-1.5 py-0.5 text-[10px] font-bold text-white tabular-nums"
                                aria-label="Notificações por ler"
                            >{{ $shellUnreadCount }}</span>
                        @endif
                    </a>
                @endforeach

                @if ($isSuperAdmin)
                    <div class="pt-4">
                        <p class="px-3.5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-ink-muted">
                            Super Admin
                        </p>
                        <a
                            href="{{ route('settings.patient-account.edit') }}"
                            @class([
                                'flex items-center gap-3 rounded-xl border px-3.5 py-2.5 text-sm font-semibold transition-colors',
                                'border-brand bg-brand-soft text-brand shadow-xs' => request()->routeIs('settings.patient-account.*'),
                                'border-transparent text-ink-muted hover:bg-canvas hover:text-ink' => ! request()->routeIs('settings.patient-account.*'),
                            ])
                        >
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            <span class="flex-1">Gerir conta do utente</span>
                        </a>
                    </div>
                @endif
            </nav>

            @if ($user)
                <div class="space-y-3 border-t border-border-subtle p-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-mint text-sm font-bold text-brand">
                            {{ $user->initials() }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-ink">{{ $firstName }}</p>
                            <p class="truncate text-xs text-ink-muted">{{ $user->role->label() }}</p>
                        </div>
                    </div>

                    @if ($isBasicPatient || $isCaregiverWithoutActiveNucleus)
                        <form method="POST" action="{{ route('logout') }}" data-logout-form>
                            @csrf
                            <button type="submit" class="btn btn-outline btn-sm w-full">
                                Terminar Sessão
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </aside>

        <!-- Main Workspace -->
        <div class="flex min-h-screen flex-1 flex-col lg:pl-60">
            <!-- Mobile Header -->
            <header class="sticky top-0 z-30 flex items-center justify-between border-b border-border-subtle bg-surface/95 px-4 py-3 backdrop-blur-xs lg:hidden">
                @if ($user && $user->isCaregiver() && $resolvedNucleus)
                    <a href="{{ route('nuclei.index') }}" class="text-xs font-semibold text-brand hover:underline">
                        &larr; Núcleos
                    </a>
                @else
                    <span class="w-16"></span>
                @endif

                <a href="{{ $isCaregiverWithoutActiveNucleus ? route('nuclei.index') : route('home') }}" class="inline-flex items-center gap-2" aria-label="Cuidador Digital">
                    <x-logo class="h-9 w-9" />
                </a>

                @if ($isBasicPatient || $isCaregiverWithoutActiveNucleus)
                    <form method="POST" action="{{ route('logout') }}" data-logout-form class="w-16 text-right">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-ink-muted hover:text-danger">
                            Sair
                        </button>
                    </form>
                @else
                    <span class="w-16"></span>
                @endif
            </header>

            <!-- Offline Status Banner -->
            <div
                id="offline-banner"
                data-offline-banner
                role="status"
                class="hidden border-b border-warning-border/40 bg-warning-bg px-4 py-2 text-center text-xs font-medium text-warning"
            >
                Sem ligação ao servidor — a mostrar agenda em cache local. Lembretes locais ativos.
            </div>
            <div
                id="offline-reminder-banner"
                role="alert"
                class="hidden border-b border-brand/30 bg-brand-soft px-4 py-2 text-center text-xs font-semibold text-brand"
            ></div>

            <main class="mx-auto w-full max-w-5xl flex-1 px-4 pt-5 pb-24 sm:px-6 lg:px-8 lg:py-8">
                @include('partials.flash')

                {{ $slot }}
            </main>
        </div>
    </div>

    <!-- Mobile Bottom Navigation -->
    <nav
        aria-label="Navegação móvel"
        class="fixed inset-x-0 bottom-0 z-40 border-t border-border-subtle bg-surface lg:hidden"
    >
        <div class="grid {{ $mobileGridCols }}">
            @foreach ($navItems as $item)
                <a
                    href="{{ route($item['route']) }}"
                    @class([
                        'flex flex-col items-center justify-center gap-1 py-2.5 text-[11px] font-semibold transition-colors',
                        'text-brand' => $item['active'],
                        'text-ink-muted hover:text-ink' => ! $item['active'],
                    ])
                    @if ($item['active']) aria-current="page" @endif
                >
                    @switch($item['icon'])
                        @case('home')
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                            @break
                        @case('nuclei')
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            @break
                        @case('chart')
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                            @break
                        @case('box')
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                            </svg>
                            @break
                        @case('settings')
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            @break
                    @endswitch
                    <span class="relative inline-flex items-center gap-1">
                        <span>{{ $item['label'] }}</span>
                        @if (! empty($item['badge']))
                            <span
                                data-unread-badge
                                class="{{ $shellUnreadCount > 0 ? '' : 'hidden' }} inline-flex min-w-[16px] items-center justify-center rounded-full bg-danger px-1 text-[9px] font-bold text-white tabular-nums"
                            >{{ $shellUnreadCount }}</span>
                        @endif
                    </span>
                </a>
            @endforeach
        </div>
    </nav>
</body>
</html>
