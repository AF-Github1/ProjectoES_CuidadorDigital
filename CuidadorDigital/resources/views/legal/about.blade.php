<x-layouts.guest title="Sobre a Aplicação" :back-href="url()->previous() !== url()->current() ? url()->previous() : route('landing')">
    <div class="card space-y-4 p-6 text-sm leading-relaxed text-ink-muted">
        <h1 class="text-2xl font-bold tracking-tight text-ink">Sobre a Aplicação</h1>
        <p>
            O <strong class="text-ink">Cuidador Digital</strong> ajuda utentes e cuidadores a manter a terapêutica
            sempre em dia, com confirmação simples de tomas, alertas de stock baixo e acompanhamento de métricas de saúde.
        </p>
        <p>
            Desenvolvido no âmbito da unidade curricular de Engenharia de Software (Grupo 3 — Universidade dos Açores).
        </p>
    </div>
</x-layouts.guest>
