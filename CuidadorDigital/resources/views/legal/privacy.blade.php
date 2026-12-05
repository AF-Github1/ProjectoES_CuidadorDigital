<x-layouts.guest title="Política de Privacidade" :back-href="url()->previous() !== url()->current() ? url()->previous() : route('landing')">
    <div class="card space-y-4 p-6 text-sm leading-relaxed text-ink-muted">
        <h1 class="text-2xl font-bold tracking-tight text-ink">Política de Privacidade</h1>
        <p>
            Os dados pessoais e de saúde registados no <strong class="text-ink">Cuidador Digital</strong> são tratados
            exclusivamente para assegurar lembretes de medicação, registo de tomas e alertas aos cuidadores autorizados
            do respetivo núcleo.
        </p>
        <p>
            O acesso a cada núcleo é isolado por controlo de permissões por utilizador. As comunicações são protegidas
            por encriptação TLS e as palavras-passe são armazenadas de forma irreversível (hash).
        </p>
        <p>
            O super administrador do núcleo pode gerir permissões, revogar acessos ou eliminar permanentemente o núcleo
            e os respetivos registos a qualquer momento.
        </p>
    </div>
</x-layouts.guest>
