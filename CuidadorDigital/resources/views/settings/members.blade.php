<x-layouts.app title="Membros e permissões">
    <div id="members-live-region" data-partial-region="members" class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">Membros e permissões</h1>
                <p class="mt-0.5 text-sm text-ink-muted">{{ $nucleus->name }}</p>
            </div>

            <div class="flex items-center gap-2">
                @can('createInvite', $nucleus)
                    <a href="{{ route('settings.invites.index') }}" class="btn btn-primary btn-sm">+ Convidar pessoa</a>
                @endcan
                <a href="{{ route('settings.index') }}" class="btn btn-outline btn-sm">&larr; Voltar</a>
            </div>
        </div>

        @error('permission')
            <x-alert type="error">{{ $message }}</x-alert>
        @enderror

        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Left: Members List -->
            <div class="space-y-4 lg:col-span-7">
                @foreach ($members as $member)
                    @php
                        $memberUser = $member->user;
                        $canManage = $currentUser->can('manageMember', [$nucleus, $member]);
                        $canTransfer = $currentUser->can('transferSuperAdmin', [$nucleus, $member]);
                    @endphp
                    <article class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3.5">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-mint text-sm font-bold text-brand">
                                {{ $memberUser->initials() }}
                            </div>
                            <div>
                                <p class="font-bold text-ink">{{ $memberUser->name }}</p>
                                <p class="text-xs text-ink-muted">{{ $memberUser->role->label() }} · {{ $memberUser->email }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($member->is_super_admin)
                                <span class="inline-flex items-center gap-1 rounded-full bg-brand-soft px-3 py-1.5 text-xs font-semibold text-brand">
                                    Super admin 🔒
                                </span>
                            @elseif ($canManage)
                                <form method="POST" action="{{ route('nuclei.members.update', [$nucleus, $member]) }}" data-ajax-form>
                                    @csrf
                                    @method('PATCH')
                                    <select
                                        name="permission"
                                        aria-label="Permissão de {{ $memberUser->name }}"
                                        data-auto-submit
                                        class="rounded-full border border-brand/40 bg-brand-soft px-3 py-1.5 text-xs font-semibold text-brand focus:border-brand focus:outline-none"
                                    >
                                        <option value="basic" @selected($member->permission->value === 'basic')>Acesso básico</option>
                                        <option value="edit" @selected($member->permission->value === 'edit')>Edição</option>
                                        @if ($currentUser->isSuperAdminOf($nucleus))
                                            <option value="full" @selected($member->permission->value === 'full')>Administrador</option>
                                        @endif
                                    </select>
                                </form>

                                @if ($canTransfer)
                                    <button
                                        type="button"
                                        data-modal-open="transfer-super-admin-{{ $member->id }}"
                                        class="btn btn-ghost btn-sm"
                                    >
                                        Transferir Super Admin
                                    </button>

                                    <x-modal-confirm
                                        :id="'transfer-super-admin-' . $member->id"
                                        title="Transferir Super Admin"
                                        :message="'Tem a certeza que pretende transferir a liderança de Super Admin para ' . $memberUser->name . '? Perderá os privilégios exclusivos de Super Admin.'"
                                        :action="route('nuclei.super-admin.transfer', [$nucleus, $member])"
                                        method="POST"
                                        confirm-label="Transferir liderança"
                                    />
                                @endif

                                @if ($nucleus->patient_id !== $memberUser->id)
                                    <button
                                        type="button"
                                        data-modal-open="remove-member-{{ $member->id }}"
                                        class="text-xs font-semibold text-danger hover:underline"
                                    >
                                        Remover
                                    </button>

                                    <x-modal-confirm
                                        :id="'remove-member-' . $member->id"
                                        title="Remover membro"
                                        :message="'Tem a certeza que pretende remover ' . $memberUser->name . ' do núcleo?'"
                                        :action="route('nuclei.members.destroy', [$nucleus, $member])"
                                        method="DELETE"
                                        confirm-label="Remover"
                                        ajax-partial="members"
                                    />
                                @endif
                            @else
                                <span class="rounded-full bg-canvas px-3 py-1.5 text-xs font-semibold text-ink-muted">
                                    {{ $member->permissionLabel() }}
                                </span>
                            @endif
                        </div>
                    </article>
                @endforeach

                @can('delete', $nucleus)
                    <section class="rounded-2xl border border-danger-border bg-danger-bg p-5">
                        <h2 class="text-sm font-bold text-danger">Zona de perigo</h2>
                        <p class="mt-1 text-xs text-danger/90">
                            Eliminar este núcleo apaga permanentemente todos os medicamentos, horários, leituras e notificações associados.
                        </p>
                        <div class="mt-4">
                            <button type="button" data-modal-open="delete-nucleus-modal" class="btn btn-danger btn-sm">
                                Apagar Núcleo
                            </button>
                        </div>
                    </section>

                    <x-modal-confirm
                        id="delete-nucleus-modal"
                        title="Apagar Núcleo"
                        :message="'Esta ação é permanente e eliminará ' . $nucleus->name . ' e todos os registos associados.'"
                        :action="route('nuclei.destroy', $nucleus)"
                        method="DELETE"
                        confirm-label="Apagar permanentemente"
                    />
                @endcan
            </div>

            <!-- Right: Permission Reference Card -->
            <aside class="lg:col-span-5">
                <div class="card space-y-4 p-6">
                    <h2 class="text-base font-bold text-ink">Níveis de permissão</h2>

                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="font-semibold text-ink">Acesso básico</dt>
                            <dd class="text-xs text-ink-muted">Consulta estado, dashboard e inventário. Utentes podem confirmar as próprias tomas; cuidadores têm acesso só de leitura.</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-ink">Edição</dt>
                            <dd class="text-xs text-ink-muted">Gere medicamentos, horários, métricas biométricas, canais externos e resolve notificações.</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-ink">Administrador</dt>
                            <dd class="text-xs text-ink-muted">Todas as permissões de edição, além de gerar convites, editar definições do núcleo e gerir membros básicos/editores.</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-brand">Super admin</dt>
                            <dd class="text-xs text-ink-muted">Controlo total do núcleo, incluindo gerir outros administradores, transferir a liderança ou apagar o núcleo.</dd>
                        </div>
                    </dl>
                </div>
            </aside>
        </div>
    </div>
</x-layouts.app>
