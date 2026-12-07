<x-layouts.guest title="Termos de Utilização" :wide="true" :back-href="url()->previous() !== url()->current() ? url()->previous() : route('landing')">
    <article class="card space-y-6 p-6 sm:p-8 text-sm leading-relaxed text-ink-muted">
        <header class="border-b border-border-subtle pb-4">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Termos de Utilização</h1>
            <p class="mt-1 text-xs text-ink-muted">
                Condições gerais de utilização da plataforma Cuidador Digital (União Europeia / Portugal).
            </p>
        </header>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">1. Objeto e Âmbito do Serviço</h2>
            <p>
                O <strong class="text-ink">Cuidador Digital</strong> é uma aplicação web de apoio à organização de medicação,
                horários de toma, controlo de inventário e acompanhamento partilhado de bem-estar entre utentes e cuidadores.
            </p>
        </section>

        <section class="space-y-2 rounded-xl border border-warning-border/60 bg-warning-bg p-4 text-ink">
            <h2 class="text-base font-bold text-warning">2. Aviso Legal Médico (Regulamento (UE) 2017/745 — MDR)</h2>
            <p class="text-sm text-ink">
                Esta aplicação <strong class="font-semibold">não constitui um dispositivo médico</strong> ao abrigo do Regulamento (UE) 2017/745,
                nem substitui aconselhamento, prescrição, diagnóstico ou acompanhamento médico profissional. Em caso de urgência
                ou emergência médica, contacte imediatamente o <strong class="font-semibold">112</strong> (Número Europeu de Emergência)
                ou a linha <strong class="font-semibold">SNS 24 (808 24 24 24)</strong>.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">3. Contas, Núcleos e Permissões</h2>
            <ul class="list-disc space-y-1 pl-5">
                <li>Cada <strong class="text-ink">Utente</strong> dispõe de um núcleo único para centralizar a sua terapêutica; cada <strong class="text-ink">Cuidador</strong> pode acompanhar um ou mais núcleos mediante convite válido.</li>
                <li>Os utilizadores são responsáveis pela veracidade das dosagens, horários e validades introduzidos, bem como pela confidencialidade das suas credenciais de acesso.</li>
                <li>O Super Administrador do núcleo é responsável pela atribuição e revisão dos níveis de permissão (Acesso Básico, Edição e Administração Completa) dos restantes membros.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">4. Utilização Aceitável e Segurança</h2>
            <p>
                É proibida a utilização da plataforma para fins ilícitos, tentativas de acesso indevido a núcleos de terceiros,
                envio de webhooks abusivos ou comprometimento da disponibilidade do serviço.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">5. Disponibilidade e Limitação de Responsabilidade</h2>
            <p>
                Embora procuremos assegurar elevada fiabilidade técnica e suporte offline local para lembretes, o Cuidador Digital
                é disponibilizado «tal como se encontra», não podendo garantir funcionamento ininterrupto face a falhas de rede,
                dispositivos ou serviços externos de terceiros.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">6. Proteção de Dados e Lei Aplicável</h2>
            <p>
                O tratamento de dados pessoais rege-se pela nossa
                <a href="{{ route('legal.privacy') }}" class="font-medium text-brand hover:underline">Política de Privacidade</a>
                e pelo Regulamento (UE) 2016/679 (RGPD). Estes Termos são regidos pela lei portuguesa e da União Europeia, sem
                prejuízo dos direitos imperativos dos consumidores e dos mecanismos de resolução alternativa de litígios aplicáveis.
            </p>
        </section>
    </article>
</x-layouts.guest>
