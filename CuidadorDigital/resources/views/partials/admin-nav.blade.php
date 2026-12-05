@php
    $admin = auth('admin')->user();
    $isInventoryActive = request()->routeIs(
        'admin.equipment.*',
        'admin.specifications.*',
        'admin.categories.*',
        'admin.locations.*',
        'admin.technicians.*',
        'admin.status-records.*'
    );
@endphp

@if ($admin && $admin->can('admin.view'))
    <nav aria-label="Navegação de administração" class="border-b-2 border-brand-500 bg-secondary text-xs font-semibold uppercase tracking-wider text-stone-200">
        <div class="mx-auto w-full max-w-[1600px] px-4 py-2.5 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between lg:hidden">
                <span class="text-brand-400">Administração</span>
                <button
                    type="button"
                    data-mobile-menu-toggle="mobile-admin-menu"
                    aria-expanded="false"
                    aria-controls="mobile-admin-menu"
                    class="inline-flex items-center gap-1.5 border border-stone-600 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-stone-200 hover:border-brand-500 hover:text-brand-400"
                >
                    <span>Menu</span>
                    <span aria-hidden="true">▾</span>
                </button>
            </div>

            <div id="mobile-admin-menu" class="mt-3 hidden flex-col gap-2 border-t border-stone-700 pt-3 lg:mt-0 lg:flex lg:flex-row lg:flex-wrap lg:items-center lg:gap-x-5 lg:gap-y-2 lg:border-t-0 lg:pt-0">
                <span class="hidden text-brand-400 lg:inline">Administração</span>

                <a
                    href="{{ route('admin.dashboard') }}"
                    @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif
                    class="py-1 hover:text-brand-400 lg:py-0 {{ request()->routeIs('admin.dashboard') ? 'text-white underline underline-offset-4' : '' }}"
                >
                    Painel
                </a>

                <a
                    href="{{ route('admin.clients.index') }}"
                    @if (request()->routeIs('admin.clients.*')) aria-current="page" @endif
                    class="py-1 hover:text-brand-400 lg:py-0 {{ request()->routeIs('admin.clients.*') ? 'text-white underline underline-offset-4' : '' }}"
                >
                    Clientes
                </a>

                <a
                    href="{{ route('admin.rentals.index') }}"
                    @if (request()->routeIs('admin.rentals.*')) aria-current="page" @endif
                    class="py-1 hover:text-brand-400 lg:py-0 {{ request()->routeIs('admin.rentals.*') ? 'text-white underline underline-offset-4' : '' }}"
                >
                    Alugueres
                </a>

                <a
                    href="{{ route('admin.orders.index') }}"
                    @if (request()->routeIs('admin.orders.*')) aria-current="page" @endif
                    class="py-1 hover:text-brand-400 lg:py-0 {{ request()->routeIs('admin.orders.*') ? 'text-white underline underline-offset-4' : '' }}"
                >
                    Pedidos
                </a>

                <div class="relative" data-dropdown>
                    <button
                        type="button"
                        data-dropdown-toggle
                        aria-expanded="false"
                        aria-haspopup="true"
                        aria-controls="admin-inventory-menu"
                        class="inline-flex items-center gap-1 py-1 uppercase hover:text-brand-400 lg:py-0 {{ $isInventoryActive ? 'text-white underline underline-offset-4' : '' }}"
                    >
                        <span>Inventário</span>
                        <span aria-hidden="true">▾</span>
                    </button>

                    <div
                        id="admin-inventory-menu"
                        data-dropdown-panel
                        class="z-40 mt-2 hidden w-56 max-w-[calc(100vw-2rem)] border border-stone-700 bg-secondary py-1 text-xs normal-case shadow-xl lg:absolute lg:left-0"
                    >
                        <a href="{{ route('admin.equipment.index') }}" @if (request()->routeIs('admin.equipment.*')) aria-current="page" @endif class="block px-4 py-2 hover:bg-secondary-soft hover:text-brand-400 {{ request()->routeIs('admin.equipment.*') ? 'bg-secondary-soft font-semibold text-brand-400' : 'text-stone-200' }}">
                            Equipamentos
                        </a>
                        <a href="{{ route('admin.specifications.index') }}" @if (request()->routeIs('admin.specifications.*')) aria-current="page" @endif class="block px-4 py-2 hover:bg-secondary-soft hover:text-brand-400 {{ request()->routeIs('admin.specifications.*') ? 'bg-secondary-soft font-semibold text-brand-400' : 'text-stone-200' }}">
                            Especificações
                        </a>
                        <a href="{{ route('admin.categories.index') }}" @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif class="block px-4 py-2 hover:bg-secondary-soft hover:text-brand-400 {{ request()->routeIs('admin.categories.*') ? 'bg-secondary-soft font-semibold text-brand-400' : 'text-stone-200' }}">
                            Categorias
                        </a>
                        <a href="{{ route('admin.locations.index') }}" @if (request()->routeIs('admin.locations.*')) aria-current="page" @endif class="block px-4 py-2 hover:bg-secondary-soft hover:text-brand-400 {{ request()->routeIs('admin.locations.*') ? 'bg-secondary-soft font-semibold text-brand-400' : 'text-stone-200' }}">
                            Locais
                        </a>
                        <a href="{{ route('admin.technicians.index') }}" @if (request()->routeIs('admin.technicians.*')) aria-current="page" @endif class="block px-4 py-2 hover:bg-secondary-soft hover:text-brand-400 {{ request()->routeIs('admin.technicians.*') ? 'bg-secondary-soft font-semibold text-brand-400' : 'text-stone-200' }}">
                            Técnicos
                        </a>
                        <a href="{{ route('admin.status-records.index') }}" @if (request()->routeIs('admin.status-records.*')) aria-current="page" @endif class="block px-4 py-2 hover:bg-secondary-soft hover:text-brand-400 {{ request()->routeIs('admin.status-records.*') ? 'bg-secondary-soft font-semibold text-brand-400' : 'text-stone-200' }}">
                            Indisponibilidades
                        </a>
                    </div>
                </div>

                @if ($admin->can('admin.manage-admins'))
                    <a
                        href="{{ route('admin.admins.index') }}"
                        @if (request()->routeIs('admin.admins.*')) aria-current="page" @endif
                        class="py-1 hover:text-brand-400 lg:py-0 {{ request()->routeIs('admin.admins.*') ? 'text-white underline underline-offset-4' : '' }}"
                    >
                        Administradores
                    </a>
                @endif

                <a
                    href="{{ route('admin.actions.index') }}"
                    @if (request()->routeIs('admin.actions.*')) aria-current="page" @endif
                    class="py-1 hover:text-brand-400 lg:py-0 {{ request()->routeIs('admin.actions.*') ? 'text-white underline underline-offset-4' : '' }}"
                >
                    Registo de ações
                </a>
            </div>
        </div>
    </nav>
@endif
