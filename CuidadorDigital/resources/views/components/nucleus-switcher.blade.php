@props([
    'nuclei',
    'activeNucleus' => null,
    'membershipLabel' => null,
])

@if ($activeNucleus && $nuclei->isNotEmpty())
    <div {{ $attributes->merge(['class' => 'inline-flex flex-col gap-1']) }}>
        <div class="flex flex-wrap items-center gap-2">
            @if (auth()->user()?->isCaregiver())
                <form method="POST" action="{{ route('nucleus.switch') }}" class="flex items-center gap-2">
                    @csrf
                    <div class="relative flex items-center">
                        <span class="pointer-events-none absolute left-3 text-brand" aria-hidden="true">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </span>
                        <select
                            name="nucleus_id"
                            aria-label="Selecionar núcleo"
                            data-auto-submit
                            class="rounded-xl border border-border-subtle bg-surface py-2 pr-8 pl-9 text-sm font-semibold text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                        >
                            @foreach ($nuclei as $nucleus)
                                <option value="{{ $nucleus->id }}" @selected($nucleus->id === $activeNucleus->id)>
                                    {{ $nucleus->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>

                <a href="{{ route('nuclei.index') }}" class="btn btn-outline btn-sm">
                    Todos os núcleos
                </a>
            @else
                <span class="inline-flex items-center gap-2 rounded-xl border border-border-subtle bg-surface px-3 py-2 text-sm font-semibold text-ink">
                    <svg class="h-4 w-4 text-brand" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>{{ $activeNucleus->name }}</span>
                </span>
            @endif
        </div>

        @if ($membershipLabel)
            <p class="text-xs text-ink-muted">Permissão: <span class="font-medium text-ink">{{ $membershipLabel }}</span></p>
        @endif
    </div>
@endif
