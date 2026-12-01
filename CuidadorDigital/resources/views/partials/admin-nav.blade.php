@php
    $admin = auth('admin')->user();
@endphp

@if ($admin && $admin->can('admin.view'))
    <nav aria-label="Navegação de administração" class="border-b-2 border-brand-500 bg-secondary text-xs font-semibold uppercase tracking-wider text-stone-200">
        <div class="mx-auto flex w-full max-w-[1600px] flex-wrap items-center gap-x-5 gap-y-2 px-4 py-2.5 sm:px-6 lg:px-8">
            <span class="text-brand-400">Administração</span>

            <a href="{{ route('admin.dashboard') }}" class="hover:text-brand-400 {{ request()->routeIs('admin.dashboard') ? 'text-white underline underline-offset-4' : '' }}">
                Painel
            </a>

            <a href="{{ route('admin.clients.index') }}" class="hover:text-brand-400">
                Clientes
            </a>

            <a href="{{ route('admin.rentals.index') }}" class="hover:text-brand-400">
                Alugueres
            </a>

            <a href="{{ route('admin.orders.index') }}" class="hover:text-brand-400">
                Pedidos
            </a>

            <div class="relative" data-dropdown>
                <button
                    type="button"
                    data-dropdown-toggle
                    aria-expanded="false"
                    class="inline-flex items-center gap-1 uppercase hover:text-brand-400"
                >
                    <span>Inventário</span>
                    <span aria-hidden="true">▾</span>
                </button>

                <div
                    data-dropdown-panel
                    class="absolute left-0 z-40 mt-2 hidden w-56 border border-stone-700 bg-secondary py-1 text-xs normal-case shadow-xl"
                >
                    <a href="{{ route('admin.equipment.index') }}" class="block px-4 py-2 text-stone-200 hover:bg-secondary-soft hover:text-brand-400">
                        Equipamentos
                    </a>
                    <a href="{{ route('admin.specifications.index') }}" class="block px-4 py-2 text-stone-200 hover:bg-secondary-soft hover:text-brand-400">
                        Especificações
                    </a>
                    <a href="{{ route('admin.categories.index') }}" class="block px-4 py-2 text-stone-200 hover:bg-secondary-soft hover:text-brand-400">
                        Categorias
                    </a>
                    <a href="{{ route('admin.locations.index') }}" class="block px-4 py-2 text-stone-200 hover:bg-secondary-soft hover:text-brand-400">
                        Locais
                    </a>
                    <a href="{{ route('admin.technicians.index') }}" class="block px-4 py-2 text-stone-200 hover:bg-secondary-soft hover:text-brand-400">
                        Técnicos
                    </a>
                    <a href="{{ route('admin.status-records.index') }}" class="block px-4 py-2 text-stone-200 hover:bg-secondary-soft hover:text-brand-400">
                        Indisponibilidades
                    </a>
                </div>
            </div>

            @if ($admin->can('admin.manage-admins'))
                <a href="{{ route('admin.admins.index') }}" class="hover:text-brand-400">
                    Administradores
                </a>
            @endif

            <a href="{{ route('admin.actions.index') }}" class="hover:text-brand-400">
                Registo de ações
            </a>
        </div>
    </nav>
@endif
