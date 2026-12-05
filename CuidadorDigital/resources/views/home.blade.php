<x-layouts.app title="Início">
    @php
        $membership = $activeNucleus ? $user->membershipFor($activeNucleus) : null;
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">
                    Olá, {{ \Illuminate\Support\Str::before($user->name, ' ') }}
                </h1>
                <p class="mt-0.5 text-sm text-ink-muted">
                    {{ $activeNucleus?->name ?? 'Ainda não pertence a nenhum núcleo.' }}
                </p>
            </div>

            @if ($activeNucleus)
                <x-nucleus-switcher
                    :nuclei="$nuclei"
                    :active-nucleus="$activeNucleus"
                    :membership-label="$membership?->permissionLabel()"
                />
            @endif
        </div>

        <div class="card p-6">
            <p class="text-sm text-ink-muted">
                @if ($activeNucleus)
                    Núcleo ativo: <strong class="text-ink">{{ $activeNucleus->name }}</strong>.
                @else
                    Introduza um código de convite nas definições ou aceite um link de convite para acompanhar um utente.
                @endif
            </p>
        </div>
    </div>
</x-layouts.app>
