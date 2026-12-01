@php
    $currentAdmin = auth('admin')->user();
    $currentClient = auth('client')->user();
@endphp

<div class="border-b border-secondary-soft bg-secondary text-xs text-stone-300">
    <div class="mx-auto flex w-full max-w-[1600px] flex-wrap items-center justify-between gap-2 px-4 py-2 sm:px-6 lg:px-8">
        <div class="flex items-center gap-4">
            <span class="font-medium text-white">Apoio: +351 296 000 000</span>
            <span class="hidden text-stone-600 sm:inline">|</span>
            <a href="{{ route('home') }}#locais" class="hidden hover:text-brand-400 sm:inline">Locais</a>
            <span class="hidden text-stone-600 sm:inline">|</span>
            <span class="border border-stone-700 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-stone-300">PT</span>
        </div>

        <div class="flex items-center gap-4">
            @if ($currentAdmin)
                <span class="inline-flex items-center gap-2">
                    <span class="bg-brand-500 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-secondary">
                        Administração
                    </span>
                    <a href="{{ route('admin.dashboard') }}" class="font-medium text-white hover:text-brand-400">
                        {{ $currentAdmin->name }}
                    </a>
                </span>
            @elseif ($currentClient)
                <a href="{{ route('client.dashboard') }}" class="font-medium text-white hover:text-brand-400">
                    {{ $currentClient->name }} — A minha conta
                </a>
            @else
                <a href="{{ route('login') }}" class="font-medium text-white hover:text-brand-400">Entrar</a>
                <span class="text-stone-600">/</span>
                <a href="{{ route('register') }}" class="font-medium text-brand-400 hover:text-brand-300">Registar</a>
            @endif
        </div>
    </div>
</div>
