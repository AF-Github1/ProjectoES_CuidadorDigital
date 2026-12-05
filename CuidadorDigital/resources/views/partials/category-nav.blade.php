@php
    $isAllCatalog = request()->routeIs('catalog.index') && ! request()->filled('category');
    $activeCategoryRoute = request()->route('category');
    $activeCategoryId = $activeCategoryRoute instanceof \App\Models\Category
        ? (int) $activeCategoryRoute->id_category
        : (request()->filled('category') ? (int) request('category') : null);
@endphp

<nav aria-label="Categorias de equipamento" class="border-b border-stone-200 bg-accent-100">
    <div class="mx-auto w-full max-w-[1600px] px-4 sm:px-6 lg:px-8">
        {{-- Desktop horizontal bar --}}
        <ul class="hidden flex-wrap items-center gap-x-5 gap-y-2 py-2.5 text-xs font-semibold uppercase tracking-wide text-ink lg:flex">
            <li>
                <a
                    href="{{ route('catalog.index') }}"
                    @if ($isAllCatalog) aria-current="page" @endif
                    class="inline-flex items-center border-2 border-brand-500 px-3.5 py-1.5 font-bold transition-colors {{ $isAllCatalog ? 'bg-brand-500 text-secondary' : 'bg-surface text-ink hover:bg-brand-500 hover:text-secondary' }}"
                >
                    Todo o catálogo
                </a>
            </li>
            @foreach ($navCategories ?? [] as $category)
                @php $isCurrentCategory = $activeCategoryId === (int) $category->id_category; @endphp
                <li>
                    <a
                        href="{{ route('catalog.category', $category) }}"
                        @if ($isCurrentCategory) aria-current="page" @endif
                        class="border-b-2 py-1 {{ $isCurrentCategory ? 'border-brand-500 text-brand-700' : 'border-transparent hover:border-brand-500 hover:text-brand-700' }}"
                    >
                        {{ $category->name }}
                    </a>
                </li>
            @endforeach
        </ul>

        {{-- Mobile collapsible menu --}}
        <div id="mobile-category-menu" class="hidden max-h-[70vh] overflow-y-auto border-t border-stone-200 py-3 lg:hidden">
            <ul class="grid grid-cols-1 gap-1.5 text-sm font-medium">
                <li>
                    <a
                        href="{{ route('catalog.index') }}"
                        @if ($isAllCatalog) aria-current="page" @endif
                        class="block border-2 border-brand-500 px-3 py-2 font-bold {{ $isAllCatalog ? 'bg-brand-500 text-secondary' : 'bg-surface text-ink hover:bg-brand-500 hover:text-secondary' }}"
                    >
                        Todo o catálogo
                    </a>
                </li>
                @foreach ($navCategories ?? [] as $category)
                    @php $isCurrentCategory = $activeCategoryId === (int) $category->id_category; @endphp
                    <li>
                        <a
                            href="{{ route('catalog.category', $category) }}"
                            @if ($isCurrentCategory) aria-current="page" @endif
                            class="block px-2 py-1.5 {{ $isCurrentCategory ? 'border-l-2 border-brand-500 bg-surface font-semibold text-brand-700' : 'text-ink hover:bg-surface' }}"
                        >
                            {{ $category->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</nav>
