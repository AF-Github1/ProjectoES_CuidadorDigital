<div {{ $attributes->merge(['class' => 'overflow-x-auto border border-border-subtle bg-surface']) }}>
    <table class="min-w-full divide-y divide-border-subtle text-left text-sm">
        @isset($head)
            <thead class="bg-brand text-xs font-semibold uppercase tracking-wider text-white">
                {{ $head }}
            </thead>
        @endisset
        <tbody class="divide-y divide-border-subtle bg-surface">
            {{ $slot }}
        </tbody>
    </table>
</div>
