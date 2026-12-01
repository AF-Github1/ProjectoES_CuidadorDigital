<nav aria-label="Categorias de equipamento" class="border-b border-stone-200 bg-accent-100">
    <div class="mx-auto w-full max-w-[1600px] px-4 sm:px-6 lg:px-8">
        {{-- Desktop horizontal bar --}}
        <ul class="hidden flex-wrap items-center gap-x-5 gap-y-2 py-2.5 text-xs font-semibold uppercase tracking-wide text-ink lg:flex">
            <li>
                <a
                    href="{{ route('catalog.index') }}"
                    class="inline-flex items-center border-2 border-brand-500 bg-surface px-3.5 py-1.5 font-bold text-ink transition-colors hover:bg-brand-500 hover:text-secondary"
                >
                    Todo o catálogo
                </a>
            </li>
            @foreach ($navCategories ?? [] as $category)
                <li>
                    <a
                        href="{{ route('catalog.category', $category) }}"
                        class="border-b-2 border-transparent py-1 hover:border-brand-500 hover:text-brand-700"
                    >
                        {{ $category->name }}
                    </a>
                </li>
            @endforeach
        </ul>

        {{-- Mobile collapsible menu --}}
        <div id="mobile-category-menu" class="hidden border-t border-stone-200 py-3 lg:hidden">
            <ul class="grid grid-cols-1 gap-1.5 text-sm font-medium">
                <li>
                    <a
                        href="{{ route('catalog.index') }}"
                        class="block border-2 border-brand-500 bg-surface px-3 py-2 font-bold text-ink hover:bg-brand-500 hover:text-secondary"
                    >
                        Todo o catálogo
                    </a>
                </li>
                @foreach ($navCategories ?? [] as $category)
                    <li>
                        <a
                            href="{{ route('catalog.category', $category) }}"
                            class="block px-2 py-1.5 text-ink hover:bg-surface"
                        >
                            {{ $category->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</nav>
