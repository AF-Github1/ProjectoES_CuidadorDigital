@props([
    'title' => 'Cuidador Digital',
    'backHref' => null,
    'showHeaderLogo' => true,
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
    <div class="mx-auto flex min-h-screen w-full max-w-md flex-col px-5 py-6 sm:justify-center sm:py-10">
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

        <main class="w-full">
            {{ $slot }}
        </main>
    </div>
</body>
</html>
