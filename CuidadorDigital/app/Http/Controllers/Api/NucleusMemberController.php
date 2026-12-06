<?php

namespace App\Http\Controllers\Api;

use App\Enums\NucleusPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Nucleus\TransferSuperAdminRequest;
use App\Http\Requests\Nucleus\UpdateMemberPermissionRequest;
use App\Http\Resources\NucleusMemberResource;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use App\Services\NucleusMemberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class NucleusMemberController extends Controller
{
    public function __construct(
        private readonly NucleusMemberService $memberService,
    ) {}

    public function index(Nucleus $nucleus): AnonymousResourceCollection
    {
        Gate::authorize('view', $nucleus);

        $members = $nucleus->members()
            ->with('user')
            ->orderByDesc('is_super_admin')
            ->orderBy('id')
            ->get();

        return NucleusMemberResource::collection($members);
    }

    public function update(UpdateMemberPermissionRequest $request, Nucleus $nucleus, User $user): NucleusMemberResource
    {
        $target = NucleusMember::query()
            ->where('nucleus_id', $nucleus->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $updated = $this->memberService->updatePermission(
            $nucleus,
            $target,
            NucleusPermission::from($request->validated('permission')),
            $request->user(),
        );

        return new NucleusMemberResource($updated->load('user'));
    }

    public function destroy(Request $request, Nucleus $nucleus, User $user): Response
    {
        $target = NucleusMember::query()
            ->where('nucleus_id', $nucleus->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $this->memberService->removeMember($nucleus, $target, $request->user());

        return response()->noContent();
    }

    public function transferSuperAdmin(TransferSuperAdminRequest $request, Nucleus $nucleus): JsonResponse
    {
        $target = NucleusMember::query()
            ->where('nucleus_id', $nucleus->id)
            ->where('user_id', $request->validated('user_id'))
            ->firstOrFail();

        $this->memberService->transferSuperAdmin($nucleus, $target, $request->user());

        return response()->json([
            'message' => 'Permissões de super administrador transferidas com sucesso.',
            'super_admin_id' => $target->user_id,
        ]);
    }
}
