@extends('layouts.app')

@section('title', 'Registo de ações — Administração')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Início', 'href' => route('home')],
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Registo de ações'],
    ]" />

    <div class="mb-6 border-b border-stone-200 pb-5">
        <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Auditoria (só leitura)</p>
        <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-ink">
            Registo de ações ({{ $actions->total() }})
        </h1>
    </div>

    <form method="GET" action="{{ route('admin.actions.index') }}" class="card mb-6 grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 lg:grid-cols-5">
        <div>
            <label for="act-admin" class="form-label">Administrador</label>
            <select id="act-admin" name="admin" class="input mt-1.5">
                <option value="">Todos</option>
                @foreach ($admins as $adm)
                    <option value="{{ $adm->id_admin }}" @selected((string) $filters['admin'] === (string) $adm->id_admin)>
                        {{ $adm->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="act-from" class="form-label">De</label>
            <input id="act-from" name="from" type="date" value="{{ $filters['from'] }}" class="input mt-1.5">
        </div>

        <div>
            <label for="act-until" class="form-label">Até</label>
            <input id="act-until" name="until" type="date" value="{{ $filters['until'] }}" class="input mt-1.5">
        </div>

        <div>
            <label for="act-q" class="form-label">Pesquisa na descrição</label>
            <input id="act-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="PIN, motivo, cliente..." class="input mt-1.5">
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-1">Filtrar</button>
            <a href="{{ route('admin.actions.index') }}" class="btn btn-ghost btn-sm">Limpar</a>
        </div>
    </form>

    @if ($actions->isEmpty())
        <x-empty-state title="Sem registos de auditoria" description="Nenhuma ação administrativa corresponde aos filtros aplicados." />
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th scope="col" class="px-4 py-3">Data / Hora</th>
                    <th scope="col" class="px-4 py-3">Administrador</th>
                    <th scope="col" class="px-4 py-3">Permissão</th>
                    <th scope="col" class="px-4 py-3">Descrição</th>
                </tr>
            </x-slot:head>
            @foreach ($actions as $action)
                <tr class="hover:bg-accent-50">
                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink-muted">
                        {{ $action->action_date?->format('d/m/Y H:i') }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 font-semibold text-ink">
                        {{ $action->admin?->name ?? ($action->id_admin !== null ? 'Administrador #' . $action->id_admin : 'Administrador removido') }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3">
                        @if ($action->admin)
                            <x-badge
                                :status="$action->admin->permission === \App\Enums\AdminPermission::Full ? 'reserved' : ($action->admin->permission === \App\Enums\AdminPermission::Partial ? 'active' : 'pending')"
                                :label="$action->admin->permission->label()"
                            />
                        @else
                            —
                        @endif
                    </td>
                    <td class="max-w-lg break-words px-4 py-3 text-sm text-ink">
                        {{ $action->description }}
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if ($actions->hasPages())
            <div class="mt-6">{{ $actions->links() }}</div>
        @endif
    @endif
@endsection
