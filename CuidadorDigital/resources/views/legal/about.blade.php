<x-layouts.guest title="Sobre a Aplicação" :wide="true" :back-href="url()->previous() !== url()->current() ? url()->previous() : route('landing')">
    <article class="card space-y-6 p-6 sm:p-8 text-sm leading-relaxed text-ink-muted">
        <header class="flex items-center gap-4 border-b border-border-subtle pb-4">
            <x-logo class="h-12 w-12 shrink-0" />
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">Sobre a Aplicação</h1>
                <p class="mt-0.5 text-xs text-ink-muted">Cuidador Digital — Gestão de Medicação e Acompanhamento</p>
            </div>
        </header>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">A nossa missão</h2>
            <p>
                O <strong class="text-ink">Cuidador Digital</strong> ajuda utentes e cuidadores a manter a terapêutica
                sempre em dia, com confirmação simples de tomas, alertas automáticos de atraso e stock baixo, e monitorização
                partilhada de métricas biométricas num espaço seguro.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">Funcionalidades principais</h2>
            <ul class="list-disc space-y-1 pl-5">
                <li>Lembretes diários e confirmação rápida de tomas com modo offline local.</li>
                <li>Controlo de inventário, validade e alertas automáticos de stock baixo.</li>
                <li>Acompanhamento de múltiplos núcleos para cuidadores com controlo granular de permissões.</li>
                <li>Dashboard analítico de adesão, alertas prioritários e exportação de relatórios (CSV / PDF / JSON).</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">Equipa e Contacto</h2>
            <p>
                Desenvolvido no âmbito da unidade curricular de Engenharia de Software (Grupo 3 — Licenciatura em Informática,
                Faculdade de Ciências e Tecnologia, Universidade dos Açores).
            </p>
            <p>
                Contacto geral e privacidade:
                <a href="mailto:privacidade@cuidadordigital.store" class="font-medium text-brand hover:underline">privacidade@cuidadordigital.store</a>.
            </p>
        </section>
    </article>
</x-layouts.guest>
