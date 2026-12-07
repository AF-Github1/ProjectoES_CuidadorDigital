@php
    use App\Enums\NotificationStatus;
    use App\Enums\NotificationType;
@endphp

<x-layouts.app title="Notificações">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">Notificações</h1>
                @if ($nucleus)
                    <p class="mt-0.5 text-sm text-ink-muted">{{ $nucleus->name }}</p>
                @endif
            </div>

            <a href="{{ route('dashboard.index') }}" class="btn btn-outline btn-sm">
                &larr; Voltar ao Dashboard
            </a>
        </div>

        @if (! $nucleus)
            <x-empty-state
                title="Sem núcleo ativo"
                description="Selecione um núcleo ou associe-se com código de convite para consultar e gerir notificações."
            >
                <x-slot:action>
                    <a href="{{ auth()->user()->isCaregiver() ? route('nuclei.index') : route('home') }}" class="btn btn-primary">
                        {{ auth()->user()->isCaregiver() ? 'Escolher núcleo' : 'Ir para Início' }}
                    </a>
                </x-slot:action>
            </x-empty-state>
        @else
            <form method="GET" action="{{ route('notifications.index') }}" class="card flex flex-wrap items-end gap-3 p-4">
                <div>
                    <label for="notif-status" class="form-label">Estado</label>
                    <select id="notif-status" name="status" class="input py-2">
                        <option value="">Todos</option>
                        <option value="unread" @selected($statusFilter === 'unread')>Por ler</option>
                        <option value="pending" @selected($statusFilter === 'pending')>Pendente</option>
                        <option value="resolved" @selected($statusFilter === 'resolved')>Resolvida</option>
                    </select>
                </div>

                <div>
                    <label for="notif-type" class="form-label">Tipo</label>
                    <select id="notif-type" name="type" class="input py-2">
                        <option value="">Todos os tipos</option>
                        @foreach (NotificationType::cases() as $notifType)
                            <option value="{{ $notifType->value }}" @selected(($typeFilter ?? '') === $notifType->value)>
                                {{ $notifType->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <label class="inline-flex items-center gap-2 pb-2.5 text-sm font-medium text-ink">
                    <input type="checkbox" name="alerts" value="1" @checked($onlyAlerts) class="h-4 w-4 rounded border-border text-brand focus:ring-brand">
                    <span>Apenas alertas</span>
                </label>

                <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
                <a href="{{ route('notifications.index') }}" class="btn btn-ghost btn-sm">Limpar</a>
            </form>

            @if (! $notifications || $notifications->isEmpty())
                <x-empty-state
                    title="Sem notificações"
                    description="Não existem notificações correspondentes aos filtros aplicados."
                />
            @else
                @php
                    $canResolveAny = $nucleus && auth()->user()->can('resolveNotification', $nucleus);
                    $canResolveOwnDose = $nucleus && auth()->user()->can('interactOwnDoseNotification', $nucleus);
                @endphp

                <div
                    class="space-y-3"
                    data-bulk-notifications
                    data-bulk-url="{{ route('notifications.bulk-update') }}"
                >
                    @if ($canResolveAny || $canResolveOwnDose)
                        <div data-bulk-toolbar class="card flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-xs">
                            <label class="inline-flex cursor-pointer items-center gap-2 font-semibold text-ink">
                                <input
                                    type="checkbox"
                                    data-bulk-select-all
                                    class="h-4 w-4 rounded border-border text-brand focus:ring-brand"
                                >
                                <span>Selecionar todos nesta página</span>
                            </label>

                            <div class="flex flex-wrap items-center gap-2">
                                <span data-bulk-count class="text-ink-muted">0 selecionados</span>
                                <button
                                    type="button"
                                    data-bulk-action="resolve"
                                    disabled
                                    class="btn btn-primary btn-sm disabled:cursor-not-allowed disabled:opacity-45"
                                >
                                    Marcar como resolvidos
                                </button>
                                @if ($canResolveAny)
                                    <button
                                        type="button"
                                        data-bulk-action="clear"
                                        disabled
                                        class="btn btn-sm border-danger/40 bg-surface text-danger hover:bg-danger-bg disabled:cursor-not-allowed disabled:opacity-45"
                                    >
                                        Limpar selecionados
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif

                    @foreach ($notifications as $notification)
                        @php
                            $tone = match ($notification->severity->value) {
                                'critical' => 'border-danger-border/60 bg-danger-bg',
                                'warning' => 'border-warning-border/60 bg-warning-bg',
                                default => 'border-border-subtle bg-surface',
                            };
                            $isDose = in_array($notification->event_type, [
                                NotificationType::DoseDue,
                                NotificationType::DoseReminder,
                                NotificationType::DoseMissed,
                                NotificationType::DoseConfirmed,
                            ], true);
                            $canResolve = $notification->status !== NotificationStatus::Resolved
                                && ($canResolveAny || ($isDose && $canResolveOwnDose));
                            $canSelect = $canResolveAny || $canResolve;
                        @endphp
                        <article
                            data-notification-card="{{ $notification->id }}"
                            data-notification-status="{{ $notification->status->value }}"
                            class="flex flex-col gap-3 rounded-2xl border p-4 sm:flex-row sm:items-center sm:justify-between {{ $tone }}"
                        >
                            <div class="flex items-start gap-3">
                                @if ($canSelect)
                                    <input
                                        type="checkbox"
                                        data-bulk-checkbox
                                        value="{{ $notification->id }}"
                                        aria-label="Selecionar notificação {{ $notification->id }}"
                                        class="mt-1 h-4 w-4 shrink-0 rounded border-border text-brand focus:ring-brand"
                                    >
                                @endif
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-bold uppercase tracking-wider text-ink-muted">
                                            {{ $notification->event_type->label() }}
                                        </span>
                                        <span class="text-xs text-ink-muted tabular-nums">
                                            · {{ $notification->occurred_at->format('d/m/Y H:i') }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-sm font-semibold text-ink">{{ $notification->message }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 pl-7 sm:pl-0">
                                <span data-notification-status-label class="rounded-full bg-surface px-3 py-1 text-xs font-semibold text-ink-muted">
                                    {{ $notification->status->label() }}
                                </span>

                                @if ($canResolve)
                                    <form
                                        method="POST"
                                        action="{{ route('notifications.update', $notification) }}"
                                        data-ajax-resolve-notification="{{ $notification->id }}"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="resolved">
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            Marcar como resolvido
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                <div>
                    {{ $notifications->links() }}
                </div>
            @endif
        @endif
    </div>
</x-layouts.app>
