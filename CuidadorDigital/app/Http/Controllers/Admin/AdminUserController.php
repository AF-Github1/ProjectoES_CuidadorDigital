<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminPermission;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\AdminActionLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function __construct(
        private AdminActionLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $admins = Admin::query()
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.admins.index', [
            'admins' => $admins,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.admins.create', [
            'permissions' => AdminPermission::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAdmin($request, true);

        $admin = Admin::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'permission' => $validated['permission'],
            'password' => $validated['password'],
        ]);

        $this->logger->log(
            $request->user('admin'),
            "Criou administrador \"{$admin->name}\" ({$admin->email}, permissão {$admin->permission->value})."
        );

        return redirect()
            ->route('admin.admins.index')
            ->with('success', "Administrador \"{$admin->name}\" criado com sucesso.");
    }

    public function edit(Admin $admin): View
    {
        return view('admin.admins.edit', [
            'adminUser' => $admin,
            'permissions' => AdminPermission::cases(),
        ]);
    }

    public function update(Request $request, Admin $admin): RedirectResponse
    {
        $actor = $request->user('admin');
        $validated = $this->validateAdmin($request, false, $admin);

        if ((int) $admin->id_admin === (int) $actor->id_admin && $validated['permission'] !== AdminPermission::Full->value) {
            return redirect()
                ->route('admin.admins.edit', $admin)
                ->with('error', 'Não pode reduzir a sua própria permissão de acesso total.');
        }

        $oldPermission = $admin->permission->value;

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'permission' => $validated['permission'],
        ];

        if (! empty($validated['password'])) {
            $attributes['password'] = $validated['password'];
        }

        $admin->update($attributes);

        $permNote = $oldPermission !== $validated['permission']
            ? " (permissão {$oldPermission}→{$validated['permission']})"
            : '';

        $this->logger->log(
            $actor,
            "Atualizou administrador \"{$admin->name}\" (#{$admin->id_admin}){$permNote}."
        );

        return redirect()
            ->route('admin.admins.index')
            ->with('success', "Administrador \"{$admin->name}\" atualizado com sucesso.");
    }

    public function destroy(Request $request, Admin $admin): RedirectResponse
    {
        $actor = $request->user('admin');

        if ((int) $admin->id_admin === (int) $actor->id_admin) {
            return redirect()
                ->route('admin.admins.index')
                ->with('error', 'Não pode eliminar a sua própria conta de administrador.');
        }

        $name = $admin->name;
        $email = $admin->email;
        $admin->delete();

        $this->logger->log(
            $actor,
            "Eliminou administrador \"{$name}\" ({$email})."
        );

        return redirect()
            ->route('admin.admins.index')
            ->with('success', "Administrador \"{$name}\" eliminado com sucesso.");
    }

    private function validateAdmin(Request $request, bool $isCreate, ?Admin $admin = null): array
    {
        $permissions = array_map(fn (AdminPermission $p) => $p->value, AdminPermission::cases());

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('admin', 'email')->ignore($admin?->id_admin, 'id_admin'),
                'unique:client,email',
            ],
            'permission' => ['required', 'string', Rule::in($permissions)],
            'password' => [
                $isCreate ? 'required' : 'nullable',
                'string',
                'confirmed',
                Password::defaults(),
            ],
        ], [
            'name.required' => 'Indique o nome do administrador.',
            'email.unique' => 'Este endereço de e-mail já está registado noutra conta.',
            'permission.in' => 'O nível de permissão selecionado não é válido.',
            'password.required' => 'Defina uma palavra-passe para o novo administrador.',
            'password.confirmed' => 'A confirmação da palavra-passe não coincide.',
        ]);
    }
}
