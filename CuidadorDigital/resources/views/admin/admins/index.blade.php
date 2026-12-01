@extends('layouts.app')

@section('title', 'Administradores — Administração')

@section('content')
    @php $currentAdminId = auth('admin')->id(); @endphp

    <x-breadcrumbs :items="[
        ['label' => 'Administração', 'href' => route('admin.dashboard')],
        ['label' => 'Administradores'],
    ]" />

    <div class="mb-6 flex flex-col items-start justify-between gap-4 border-b border-stone-200 pb-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Gestão de acessos</p>
            <h1 class="mt-1 font-display text-3xl font-bold text-ink">Administradores ({{ $admins->total() }})</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('admin.admins.index') }}" class="flex gap-2">
                <input name="q" type="search" value="{{ $q }}" placeholder="Nome ou e-mail..." class="input w-56">
                <button type="submit" class="btn btn-secondary btn-sm">Pesquisar</button>
            </form>
            <a href="{{ route('admin.admins.create') }}" class="btn btn-primary btn-sm">+ Novo administrador</a>
        </div>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3">Nome</th>
                <th class="px-4 py-3">E-mail</th>
                <th class="px-4 py-3">Permissão</th>
                <th class="px-4 py-3 text-right">Ações</th>
            </tr>
        </x-slot:head>
        @foreach ($admins as $item)
            <tr class="hover:bg-accent-50">
                <td class="px-4 py-3 font-semibold text-ink">
                    {{ $item->name }}
                    @if ((int) $item->id_admin === (int) $currentAdminId)
                        <span class="ml-1 text-xs font-normal text-brand-700">(você)</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-xs text-ink-muted">{{ $item->email }}</td>
                <td class="px-4 py-3">
                    <x-badge :status="$item->permission === \App\Enums\AdminPermission::Full ? 'reserved' : ($item->permission === \App\Enums\AdminPermission::Partial ? 'active' : 'pending')" :label="$item->permission->label()" />
                </td>
                <td class="whitespace-nowrap px-4 py-3 text-right">
                    <div class="inline-flex items-center gap-2">
                        <a href="{{ route('admin.admins.edit', $item) }}" class="btn btn-secondary btn-sm">Editar</a>
                        @if ((int) $item->id_admin !== (int) $currentAdminId)
                            <button type="button" data-modal-open="del-admin-{{ $item->id_admin }}" class="btn btn-danger btn-sm">Eliminar</button>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-table>

    @if ($admins->hasPages())
        <div class="mt-6">{{ $admins->links() }}</div>
    @endif

    @foreach ($admins as $item)
        @if ((int) $item->id_admin !== (int) $currentAdminId)
            <x-modal-confirm
                id="del-admin-{{ $item->id_admin }}"
                title="Eliminar administrador {{ $item->name }}"
                message="Tem a certeza que pretende remover esta conta de administrador?"
                :action="route('admin.admins.destroy', $item)"
                method="DELETE"
                confirm-label="Eliminar"
            />
        @endif
    @endforeach
@endsection
