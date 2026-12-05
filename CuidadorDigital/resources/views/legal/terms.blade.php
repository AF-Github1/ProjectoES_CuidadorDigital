<x-layouts.guest title="Termos de Utilização" :back-href="url()->previous() !== url()->current() ? url()->previous() : route('landing')">
    <div class="card space-y-4 p-6 text-sm leading-relaxed text-ink-muted">
        <h1 class="text-2xl font-bold tracking-tight text-ink">Termos de Utilização</h1>
        <p>
            O <strong class="text-ink">Cuidador Digital</strong> é uma plataforma de apoio à gestão de medicação,
            horários de toma e monitorização de bem-estar em contexto familiar e de acompanhamento.
        </p>
        <p>
            Esta aplicação não substitui aconselhamento, diagnóstico ou acompanhamento médico profissional.
            Em caso de emergência médica, contacte de imediato o 112 ou o SNS 24 (808 24 24 24).
        </p>
        <p>
            Cada utilizador é responsável pela exatidão dos dados introduzidos no seu núcleo, pela proteção das suas
            credenciais de acesso e pela gestão das permissões concedidas aos cuidadores convidados.
        </p>
    </div>
</x-layouts.guest>
