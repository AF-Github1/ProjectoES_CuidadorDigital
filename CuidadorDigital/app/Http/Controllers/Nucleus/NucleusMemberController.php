<?php

namespace App\Http\Controllers\Nucleus;

use App\Enums\NucleusPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Nucleus\UpdateMemberPermissionRequest;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Services\NucleusMemberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NucleusMemberController extends Controller
{
    public function __construct(
        private readonly NucleusMemberService $memberService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');
        if ($nucleus === null) {
            return redirect()->route('home')->with('info', 'Associe-se a um núcleo para ver os membros.');
        }

        $members = $nucleus->members()
            ->with('user')
            ->orderByDesc('is_super_admin')
            ->orderBy('id')
            ->get();

        return view('settings.members', [
            'nucleus' => $nucleus,
            'members' => $members,
            'currentUser' => $request->user(),
        ]);
    }

    public function update(UpdateMemberPermissionRequest $request, Nucleus $nucleus, NucleusMember $member): RedirectResponse|JsonResponse
    {
        $permission = NucleusPermission::from($request->validated('permission'));

        $updated = $this->memberService->updatePermission($nucleus, $member, $permission, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Permissão do membro atualizada com sucesso.',
                'member_id' => $updated->id,
                'permission' => $updated->permission->value,
                'permission_label' => $updated->permissionLabel(),
            ]);
        }

        return back()->with('status', 'Permissão do membro atualizada com sucesso.');
    }

    public function destroy(Request $request, Nucleus $nucleus, NucleusMember $member): RedirectResponse|JsonResponse
    {
        $id = $member->id;
        $this->memberService->removeMember($nucleus, $member, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Membro removido do núcleo.',
                'deleted_id' => $id,
            ]);
        }

        return back()->with('status', 'Membro removido do núcleo.');
    }

    public function transferSuperAdmin(Request $request, Nucleus $nucleus, NucleusMember $member): RedirectResponse
    {
        $this->memberService->transferSuperAdmin($nucleus, $member, $request->user());

        return back()->with('status', 'Permissões de super administrador transferidas com sucesso.');
    }
}
