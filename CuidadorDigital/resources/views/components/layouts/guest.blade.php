@props([
    'title' => 'Cuidador Digital',
    'backHref' => null,
    'showHeaderLogo' => true,
    'wide' => false,
    'split' => false,
    'showFooterLegal' => true,
])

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
<body class="min-h-screen bg-canvas text-ink">
    @if ($split)
        <div class="grid min-h-screen lg:grid-cols-12">
            <!-- Brand Panel (Desktop) -->
            <aside class="hidden lg:col-span-5 lg:flex lg:flex-col lg:justify-between lg:bg-brand lg:p-10 lg:text-white xl:col-span-5 xl:p-12">
                <a href="{{ route('landing') }}" class="inline-flex items-center gap-3 text-white">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-xs">
                        <x-logo class="h-8 w-8" />
                    </span>
                    <span class="text-lg font-bold tracking-tight">Cuidador Digital</span>
                </a>

                <div class="my-auto space-y-6 py-8">
                    <h2 class="text-3xl leading-tight font-bold tracking-tight">
                        A sua medicação e acompanhamento sempre em dia.
                    </h2>
                    <p class="text-sm leading-relaxed text-white/85">
                        Lembretes simples de toma, controlo de stock, alertas em tempo real e monitorização biométrica partilhada num núcleo seguro entre utente e cuidadores.
                    </p>
                    <ul class="space-y-3 pt-2 text-sm text-white/90">
                        <li class="flex items-center gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/20 text-xs font-bold">✓</span>
                            <span>Confirmação de tomas com alertas automáticos de atraso</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/20 text-xs font-bold">✓</span>
                            <span>Núcleos partilhados com permissões por perfil</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/20 text-xs font-bold">✓</span>
                            <span>Conformidade com o RGPD e proteção de dados de saúde</span>
                        </li>
                    </ul>
                </div>

                <div class="flex flex-wrap items-center gap-4 text-xs text-white/75">
                    <a href="{{ route('legal.privacy') }}" class="hover:text-white hover:underline">Privacidade</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('legal.terms') }}" class="hover:text-white hover:underline">Termos</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('legal.about') }}" class="hover:text-white hover:underline">Sobre</a>
                </div>
            </aside>

            <!-- Form / Action Column -->
            <div class="flex min-h-screen flex-col justify-between px-5 py-6 sm:px-8 sm:py-10 lg:col-span-7 lg:px-12">
                <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
                    @if ($backHref || $showHeaderLogo)
                        <header class="mb-6 flex items-center justify-between">
                            @if ($backHref)
                                <a
                                    href="{{ $backHref }}"
                                    class="inline-flex items-center gap-1.5 rounded-xl px-2 py-1.5 text-sm font-medium text-ink-muted transition-colors hover:bg-surface hover:text-ink"
                                >
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                    </svg>
                                    <span>Voltar</span>
                                </a>
                            @else
                                <span class="w-16"></span>
                            @endif

                            @if ($showHeaderLogo)
                                <a href="{{ route('landing') }}" class="inline-flex items-center justify-center lg:hidden" aria-label="Cuidador Digital">
                                    <x-logo class="h-10 w-10" />
                                </a>
                            @endif

                            <span class="w-16"></span>
                        </header>
                    @endif

                    @include('partials.flash')

                    <main class="w-full">
                        {{ $slot }}
                    </main>
                </div>

                @if ($showFooterLegal)
                    <footer class="mx-auto mt-8 flex w-full max-w-md flex-wrap items-center justify-center gap-3 text-xs text-ink-muted lg:hidden">
                        <a href="{{ route('legal.privacy') }}" class="hover:text-brand hover:underline">Privacidade</a>
                        <span aria-hidden="true">·</span>
                        <a href="{{ route('legal.terms') }}" class="hover:text-brand hover:underline">Termos</a>
                        <span aria-hidden="true">·</span>
                        <a href="{{ route('legal.about') }}" class="hover:text-brand hover:underline">Sobre</a>
                    </footer>
                @endif
            </div>
        </div>
    @else
        <div class="mx-auto flex min-h-screen w-full {{ $wide ? 'max-w-3xl' : 'max-w-md' }} flex-col px-5 py-6 sm:justify-center sm:py-10">
            @if ($backHref || $showHeaderLogo)
                <header class="mb-6 flex items-center justify-between">
                    @if ($backHref)
                        <a
                            href="{{ $backHref }}"
                            class="inline-flex items-center gap-1.5 rounded-xl px-2 py-1.5 text-sm font-medium text-ink-muted transition-colors hover:bg-surface hover:text-ink"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                            <span>Voltar</span>
                        </a>
                    @else
                        <span class="w-16"></span>
                    @endif

                    @if ($showHeaderLogo)
                        <a href="{{ route('landing') }}" class="inline-flex items-center justify-center" aria-label="Cuidador Digital">
                            <x-logo class="h-10 w-10" />
                        </a>
                    @endif

                    <span class="w-16"></span>
                </header>
            @endif

            @include('partials.flash')

            <main class="w-full flex-1">
                {{ $slot }}
            </main>

            @if ($showFooterLegal)
                <footer class="mt-8 flex flex-wrap items-center justify-center gap-3 text-xs text-ink-muted">
                    <a href="{{ route('legal.privacy') }}" class="hover:text-brand hover:underline">Privacidade</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('legal.terms') }}" class="hover:text-brand hover:underline">Termos</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('legal.about') }}" class="hover:text-brand hover:underline">Sobre</a>
                </footer>
            @endif
        </div>
    @endif
</body>
</html>
