<?php

namespace App\Http\Controllers\Nucleus;

use App\Enums\NucleusPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Nucleus\UpdateMemberPermissionRequest;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Services\NucleusMemberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NucleusMemberController extends Controller
{
    public function __construct(
        private readonly NucleusMemberService $memberService,
    ) {}

    public function update(UpdateMemberPermissionRequest $request, Nucleus $nucleus, NucleusMember $member): RedirectResponse
    {
        $permission = NucleusPermission::from($request->validated('permission'));

        $this->memberService->updatePermission($nucleus, $member, $permission, $request->user());

        return back()->with('status', 'Permissão do membro atualizada com sucesso.');
    }

    public function destroy(Request $request, Nucleus $nucleus, NucleusMember $member): RedirectResponse
    {
        $this->memberService->removeMember($nucleus, $member, $request->user());

        return back()->with('status', 'Membro removido do núcleo.');
    }

    public function transferSuperAdmin(Request $request, Nucleus $nucleus, NucleusMember $member): RedirectResponse
    {
        $this->memberService->transferSuperAdmin($nucleus, $member, $request->user());

        return back()->with('status', 'Permissões de super administrador transferidas com sucesso.');
    }
}
