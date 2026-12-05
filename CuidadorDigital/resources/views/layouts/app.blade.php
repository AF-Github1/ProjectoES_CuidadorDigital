<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'Alugueres Construção Civil Lda.'))</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=space-grotesk:500,600,700|inter:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body id="topo" class="flex min-h-screen flex-col bg-surface-muted text-ink antialiased">
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border-2 focus:border-brand-500 focus:bg-secondary focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-white"
    >
        Saltar para o conteúdo principal
    </a>

    @include('partials.utility-bar')

    <div class="z-40 shadow-sm lg:sticky lg:top-0">
        @include('partials.header')
        @include('partials.category-nav')

        @if (auth('admin')->check())
            @include('partials.admin-nav')
        @endif
    </div>

    <main id="main-content" class="flex-1">
        @include('partials.flash')

        @hasSection('full-width')
            @yield('full-width')
        @endif

        @hasSection('content')
            <div class="mx-auto w-full max-w-[1600px] px-4 py-8 sm:px-6 lg:px-8">
                @yield('content')
            </div>
        @endif
    </main>

    @include('partials.footer')

    <button
        type="button"
        id="back-to-top"
        data-back-to-top
        aria-label="Voltar ao topo"
        class="fixed bottom-6 right-6 z-30 hidden inline-flex items-center gap-1.5 border-2 border-brand-500 bg-secondary px-3.5 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-lg transition-colors hover:bg-brand-500 hover:text-secondary focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2"
    >
        <span aria-hidden="true">↑</span>
        <span>Topo</span>
    </button>
</body>
</html>
