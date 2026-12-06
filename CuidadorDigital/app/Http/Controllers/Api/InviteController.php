<?php

namespace App\Http\Controllers\Api;

use App\Enums\NucleusPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Nucleus\CreateInviteRequest;
use App\Http\Resources\InviteLinkResource;
use App\Http\Resources\NucleusMemberResource;
use App\Models\Nucleus;
use App\Services\InviteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InviteController extends Controller
{
    public function __construct(
        private readonly InviteService $inviteService,
    ) {}

    public function store(CreateInviteRequest $request, Nucleus $nucleus): JsonResponse
    {
        Gate::authorize('createInvite', $nucleus);

        $permission = NucleusPermission::from($request->validated('permission'));
        if ($permission === NucleusPermission::Full && ! $request->user()->isSuperAdminOf($nucleus)) {
            abort(403, 'Apenas o Super Administrador pode gerar convites de Administrador.');
        }

        $invite = $this->inviteService->create(
            $nucleus,
            $request->user(),
            $permission,
            (int) ($request->validated('expires_in_hours') ?? 48),
        );

        return (new InviteLinkResource($invite))
            ->response()
            ->setStatusCode(201);
    }

    public function accept(Request $request, string $token): JsonResponse
    {
        $membership = $this->inviteService->accept($token, $request->user());
        $membership->load('user');

        return response()->json([
            'message' => 'Convite aceite com sucesso.',
            'membership' => new NucleusMemberResource($membership),
        ]);
    }
}
