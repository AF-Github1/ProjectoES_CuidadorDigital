@props([
    'amount' => 0,
    'suffix' => null,
])

<span {{ $attributes }}>{{ number_format((float) $amount, 2, ',', '.') }} €@if($suffix)<span class="text-xs font-normal text-ink-muted">{{ $suffix }}</span>@endif</span>
