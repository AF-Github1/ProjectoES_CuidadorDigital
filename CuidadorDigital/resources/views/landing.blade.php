<x-layouts.guest title="Bem-vindo" :show-header-logo="false" :split="true">
    <div class="flex flex-col items-center text-center">
        <x-logo class="h-20 w-20" />

        <h1 class="mt-5 text-3xl font-bold tracking-tight text-ink">Cuidador Digital</h1>
        <p class="mt-2 text-base text-ink-muted">A sua medicação sempre em dia</p>

        <div class="mt-8 flex w-full flex-col gap-3">
            <a href="{{ route('register') }}" class="btn btn-primary btn-lg w-full">
                Criar conta
            </a>
            <a href="{{ route('login') }}" class="btn btn-outline btn-lg w-full">
                Já tenho conta
            </a>
        </div>

        <div class="mt-6 w-full rounded-2xl border border-border-subtle bg-surface p-4 text-left">
            <p class="text-xs font-semibold text-ink">Recebeu um convite de núcleo?</p>
            <p class="mt-1 text-xs text-ink-muted">
                Pode criar a sua conta de cuidador já associada ao núcleo com o código <span class="font-mono font-semibold text-ink">CD-XXXX-XXXX</span>.
            </p>
            <a href="{{ route('register', ['role' => 'caregiver']) }}#register-invite-section" class="mt-2.5 inline-flex items-center gap-1 text-xs font-semibold text-brand hover:underline">
                Criar conta com código de convite &rarr;
            </a>
        </div>
    </div>
</x-layouts.guest>
