<x-layouts.guest title="Política de Privacidade" :wide="true" :back-href="url()->previous() !== url()->current() ? url()->previous() : route('landing')">
    <article class="card space-y-6 p-6 sm:p-8 text-sm leading-relaxed text-ink-muted">
        <header class="border-b border-border-subtle pb-4">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Política de Privacidade</h1>
            <p class="mt-1 text-xs text-ink-muted">
                Em conformidade com o Regulamento (UE) 2016/679 (RGPD) e a Lei n.º 58/2019 (Portugal). Última atualização: 2026.
            </p>
        </header>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">1. Responsável pelo Tratamento de Dados</h2>
            <p>
                A plataforma <strong class="text-ink">Cuidador Digital</strong> é gerida no âmbito do projeto académico de
                Engenharia de Software (Grupo 3 — Universidade dos Açores, Ponta Delgada, Portugal). Para questões relacionadas
                com privacidade ou exercício dos seus direitos, pode contactar através de
                <a href="mailto:privacidade@cuidadordigital.store" class="font-medium text-brand hover:underline">privacidade@cuidadordigital.store</a>.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">2. Dados Pessoais e Dados Relativos à Saúde Recolhidos</h2>
            <p>
                Para o funcionamento do serviço são recolhidos e tratados os seguintes dados:
            </p>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong class="text-ink">Dados de identificação e contacto:</strong> nome completo, endereço de email, número de telefone, papel na plataforma (Utente ou Cuidador) e data de nascimento (opcional).</li>
                <li><strong class="text-ink">Dados relativos à saúde (categoria especial — Art. 9.º do RGPD):</strong> condições clínicas indicadas voluntariamente, inventário de medicamentos, regimes e horários de toma, confirmações de consumo e leituras biométricas monitorizadas (ex.: saturação de oxigénio, frequência cardíaca).</li>
                <li><strong class="text-ink">Dados de localização e alertas:</strong> histórico de localizações do utente quando associado a dispositivos de monitorização, notificações geradas e canais externos configurados (email/webhook).</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">3. Finalidades e Fundamento Jurídico</h2>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong class="text-ink">Prestação do serviço (Art. 6.º, n.º 1, al. b) RGPD):</strong> autenticação, gestão de núcleos familiares/cuidados, lembretes de toma, controlo de stock e emissão de alertas.</li>
                <li><strong class="text-ink">Tratamento de dados de saúde (Art. 9.º, n.º 2, al. a) RGPD):</strong> baseado exclusivamente no <strong class="text-ink">consentimento explícito</strong> do titular aquando da criação de conta e registo voluntário de dados no núcleo.</li>
                <li><strong class="text-ink">Segurança e auditoria técnica (Art. 6.º, n.º 1, al. f) RGPD):</strong> prevenção de acessos não autorizados, limitação de tentativas de início de sessão e integridade do serviço.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">4. Alojamento na União Europeia e Partilha de Dados</h2>
            <p>
                Os dados são alojados em infraestrutura na União Europeia (AWS <code class="rounded bg-canvas px-1.5 py-0.5 text-xs text-ink">eu-north-1</code>, Estocolmo),
                não sendo transferidos para países terceiros fora do Espaço Económico Europeu (EEE), salvo quando o próprio
                utilizador configura expressamente um webhook externo sob a sua responsabilidade. Os dados de cada núcleo são
                partilhados apenas com os cuidadores convidados pelo administrador do núcleo, de acordo com o nível de permissão atribuído.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">5. Prazo de Conservação</h2>
            <p>
                Os dados são conservados apenas enquanto a conta ou o núcleo permanecerem ativos. O Super Administrador do núcleo
                pode eliminar permanentemente o núcleo e todos os registos associados (medicamentos, regimes, tomas, biométricas,
                localizações e notificações) a qualquer momento através das Definições.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">6. Direitos do Titular dos Dados (Arts. 15.º a 22.º RGPD)</h2>
            <p>Enquanto titular dos dados, tem o direito de:</p>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong class="text-ink">Acesso e Retificação:</strong> consultar e corrigir os seus dados pessoais e de perfil a qualquer momento.</li>
                <li><strong class="text-ink">Apagamento («Direito a ser esquecido»):</strong> solicitar ou executar a eliminação permanente do núcleo e dados associados.</li>
                <li><strong class="text-ink">Portabilidade:</strong> exportar os dados do núcleo em formatos estruturados (JSON, CSV e relatório visual) diretamente a partir da aplicação.</li>
                <li><strong class="text-ink">Limitação, Oposição e Retirada de Consentimento:</strong> retirar o consentimento a qualquer momento, sem comprometer a licitude do tratamento efetuado anteriormente.</li>
                <li><strong class="text-ink">Reclamação à Autoridade de Controlo:</strong> apresentar reclamação junto da <strong class="text-ink">CNPD — Comissão Nacional de Proteção de Dados</strong> (<a href="https://www.cnpd.pt" target="_blank" rel="noopener noreferrer" class="font-medium text-brand hover:underline">www.cnpd.pt</a>).</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">7. Medidas de Segurança</h2>
            <p>
                Aplicamos medidas técnicas e organizativas adequadas (Art. 32.º RGPD), incluindo comunicações cifradas via HTTPS/TLS,
                armazenamento irreversível de palavras-passe com hashing criptográfico seguro, proteção CSRF, isolamento lógico
                por núcleo e controlo de acessos baseado em permissões (RBAC).
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-base font-bold text-ink">8. Cookies e Armazenamento Local (Diretiva ePrivacy / Lei n.º 41/2004)</h2>
            <p>
                O Cuidador Digital utiliza exclusivamente <strong class="text-ink">cookies estritamente necessários</strong> ao funcionamento
                técnico da sessão autenticada e proteção contra pedidos forjados (CSRF), bem como armazenamento local no dispositivo
                para suporte offline dos lembretes de medicação (PWA). <strong class="text-ink">Não utilizamos cookies publicitários,
                de analítica de terceiros nem de rastreio comportamental.</strong>
            </p>
        </section>
    </article>
</x-layouts.guest>
