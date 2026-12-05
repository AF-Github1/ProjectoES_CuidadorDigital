<footer id="locais" class="mt-16 border-t-4 border-brand-500 bg-secondary text-stone-300">
    <div class="mx-auto w-full max-w-[1600px] px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
            {{-- Empresa --}}
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="flex h-7 w-7 items-center justify-center border border-stone-600 bg-secondary-soft" aria-hidden="true">
                        <span class="h-2.5 w-2.5 bg-brand-500"></span>
                    </span>
                    <h2 class="font-display text-sm font-bold uppercase tracking-wider text-white">
                        Empresa
                    </h2>
                </div>
                <p class="mt-3 text-sm text-stone-400">
                    Alugueres Construção Civil Lda. — Aluguer profissional de equipamento e veículos de construção na Região Autónoma dos Açores.
                </p>
                <p class="mt-3 text-xs text-stone-400">
                    Tel.: +351 296 000 000<br>
                    E-mail: geral@alugueres-acores.pt
                </p>
            </div>

            {{-- Equipamento --}}
            <div>
                <h2 class="font-display text-sm font-bold uppercase tracking-wider text-white">Equipamento</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a href="{{ route('catalog.index') }}" class="hover:text-brand-400">Catálogo completo</a></li>
                    @foreach (($navCategories ?? collect())->take(5) as $cat)
                        <li>
                            <a
                                href="{{ route('catalog.category', $cat) }}"
                                class="hover:text-brand-400"
                            >
                                {{ $cat->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Apoio & Armazéns --}}
            <div>
                <h2 class="font-display text-sm font-bold uppercase tracking-wider text-white">Apoio &amp; Locais</h2>
                <ul class="mt-3 space-y-2 text-xs text-stone-400">
                    @forelse ($footerWarehouses ?? [] as $warehouse)
                        <li>
                            <span class="font-semibold text-stone-200">{{ $warehouse->name ?? 'Armazém' }}</span><br>
                            {{ $warehouse->address }}
                        </li>
                    @empty
                        <li>Ponta Delgada · Ribeira Grande · Lagoa · Angra do Heroísmo</li>
                    @endforelse
                </ul>
            </div>

            {{-- Conta --}}
            <div>
                <h2 class="font-display text-sm font-bold uppercase tracking-wider text-white">Conta</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @if (auth('admin')->check())
                        <li><a href="{{ route('admin.dashboard') }}" class="hover:text-brand-400">Painel de administração</a></li>
                    @elseif (auth('client')->check())
                        <li><a href="{{ route('client.dashboard') }}" class="hover:text-brand-400">Painel do cliente</a></li>
                        <li><a href="{{ route('client.rentals.index') }}" class="hover:text-brand-400">Os meus alugueres</a></li>
                        <li><a href="{{ route('cart.index') }}" class="hover:text-brand-400">Carrinho</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="hover:text-brand-400">Iniciar sessão</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-brand-400">Criar conta de cliente</a></li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="mt-10 flex flex-col items-start justify-between gap-2 border-t border-secondary-soft pt-6 text-xs text-stone-400 sm:flex-row sm:items-center">
            <p>&copy; {{ date('Y') }} Alugueres Construção Civil Lda. Todos os direitos reservados.</p>
            <p>Aluguer profissional de equipamento e maquinaria · Região Autónoma dos Açores.</p>
        </div>
    </div>
</footer>
