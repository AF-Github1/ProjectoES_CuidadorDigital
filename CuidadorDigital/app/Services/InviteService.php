<?php

namespace App\Services;

use App\Enums\NucleusPermission;
use App\Exceptions\InvalidInviteTokenException;
use App\Exceptions\NucleusPermissionException;
use App\Models\InviteLink;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class InviteService
# Serviço para criação de convite, validação, revogação
{
    public function create(
        Nucleus $nucleus,
        User $creator,
        NucleusPermission $permission,
        int $expiresInHours = 48,
    ): InviteLink {
        if ($permission === NucleusPermission::Full && ! $creator->isSuperAdminOf($nucleus)) {
            throw new NucleusPermissionException('Apenas o Super Administrador pode gerar convites de Administrador.');
        }

        $invite = InviteLink::create([
            'nucleus_id' => $nucleus->id,
            'created_by' => $creator->id,
            'token' => Str::random(64),
            'code' => $this->generateUniqueCode(),
            'permission' => $permission,
            'expires_at' => now()->addHours($expiresInHours),
        ]);

        Log::info('nucleus.invite_created', [
            'invite_id' => $invite->id,
            'nucleus_id' => $nucleus->id,
            'created_by' => $creator->id,
            'permission' => $permission->value,
        ]);

        return $invite;
    }

    public function findValidByTokenOrCode(string $tokenOrCode): InviteLink
    {
        $trimmed = trim($tokenOrCode);
        $normalizedCode = mb_strtoupper($trimmed);

        $invite = InviteLink::with('nucleus')
            ->where('token', $trimmed)
            ->orWhere('code', $normalizedCode)
            ->first();

        if ($invite === null || ! $invite->isValid()) {
            throw new InvalidInviteTokenException;
        }

        return $invite;
    }

    public function accept(string $tokenOrCode, User $user): NucleusMember
    # verificação de convite, adiciona utilizador ao núcleo
    {
        $trimmed = trim($tokenOrCode);
        $normalizedCode = mb_strtoupper($trimmed);

        return DB::transaction(function () use ($trimmed, $normalizedCode, $user): NucleusMember {
            $invite = InviteLink::query()
                ->where('token', $trimmed)
                ->orWhere('code', $normalizedCode)
                ->lockForUpdate()
                ->first();

            if ($invite === null || ! $invite->isValid()) {
                throw new InvalidInviteTokenException;
            }

            $alreadyMember = NucleusMember::query()
                ->where('nucleus_id', $invite->nucleus_id)
                ->where('user_id', $user->id)
                ->exists();

            if ($alreadyMember) {
                throw new InvalidInviteTokenException('Já faz parte deste núcleo.');
            }

            $membership = NucleusMember::create([
                'nucleus_id' => $invite->nucleus_id,
                'user_id' => $user->id,
                'permission' => $invite->permission,
                'is_super_admin' => false,
            ]);

            $invite->forceFill([
                'used_at' => now(),
                'used_by' => $user->id,
            ])->save();

            Log::info('nucleus.invite_accepted', [
                'invite_id' => $invite->id,
                'nucleus_id' => $invite->nucleus_id,
                'user_id' => $user->id,
                'permission' => $invite->permission->value,
            ]);

            return $membership;
        });
    }

    public function revoke(InviteLink $invite): void
    # se tiver sido utilizado, ou o tempo máximo passou, o convite deixa de ser valido
    {
        if ($invite->isUsed()) {
            return;
        }

        $invite->forceFill([
            'expires_at' => now()->subSecond(),
        ])->save();

        Log::info('nucleus.invite_revoked', [
            'invite_id' => $invite->id,
            'nucleus_id' => $invite->nucleus_id,
        ]);
    }

    private function generateUniqueCode(): string
    # geração de código
    {
        do {
            $code = 'CD-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4));
        } while (InviteLink::where('code', $code)->exists());

        return $code;
    }
}
