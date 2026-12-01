<div {{ $attributes->merge(['class' => 'overflow-x-auto border border-stone-200 bg-surface']) }}>
    <table class="min-w-full divide-y divide-stone-200 text-left text-sm">
        @isset($head)
            <thead class="bg-secondary text-xs font-semibold uppercase tracking-wider text-white">
                {{ $head }}
            </thead>
        @endisset
        <tbody class="divide-y divide-stone-200 bg-surface">
            {{ $slot }}
        </tbody>
    </table>
</div>
