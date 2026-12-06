<?php

namespace App\Services;

use App\Enums\NucleusPermission;
use App\Exceptions\NucleusPermissionException;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class NucleusMemberService
{
    public function updatePermission(
        Nucleus $nucleus,
        NucleusMember $target,
        NucleusPermission $newPermission,
        User $actor,
    ): NucleusMember {
        Gate::forUser($actor)->authorize('manageMember', [$nucleus, $target]);

        if ($newPermission === NucleusPermission::Full && ! $actor->isSuperAdminOf($nucleus)) {
            throw new NucleusPermissionException('Apenas o Super Administrador pode atribuir permissões de Administrador.');
        }

        $previous = $target->permission;

        $target->forceFill([
            'permission' => $newPermission,
        ])->save();

        Log::info('nucleus.member_permission_updated', [
            'nucleus_id' => $nucleus->id,
            'target_member_id' => $target->id,
            'target_user_id' => $target->user_id,
            'actor_id' => $actor->id,
            'previous_permission' => $previous->value,
            'new_permission' => $newPermission->value,
        ]);

        return $target;
    }

    public function removeMember(Nucleus $nucleus, NucleusMember $target, User $actor): void
    {
        Gate::forUser($actor)->authorize('manageMember', [$nucleus, $target]);

        if ($target->is_super_admin || $nucleus->patient_id === $target->user_id) {
            throw new NucleusPermissionException('Não é possível remover o utente ou o super administrador do núcleo.');
        }

        $targetUserId = $target->user_id;
        $target->delete();

        Log::info('nucleus.member_removed', [
            'nucleus_id' => $nucleus->id,
            'removed_user_id' => $targetUserId,
            'actor_id' => $actor->id,
        ]);
    }

    public function transferSuperAdmin(Nucleus $nucleus, NucleusMember $newSuperAdmin, User $currentSuperAdmin): void
    {
        Gate::forUser($currentSuperAdmin)->authorize('transferSuperAdmin', [$nucleus, $newSuperAdmin]);

        DB::transaction(function () use ($nucleus, $newSuperAdmin): void {
            NucleusMember::query()
                ->where('nucleus_id', $nucleus->id)
                ->where('is_super_admin', true)
                ->update([
                    'is_super_admin' => false,
                    'permission' => NucleusPermission::Full->value,
                ]);

            $newSuperAdmin->forceFill([
                'permission' => NucleusPermission::Full,
                'is_super_admin' => true,
            ])->save();

            $nucleus->forceFill([
                'super_admin_id' => $newSuperAdmin->user_id,
            ])->save();
        });

        Log::warning('nucleus.super_admin_transferred', [
            'nucleus_id' => $nucleus->id,
            'previous_super_admin_id' => $currentSuperAdmin->id,
            'new_super_admin_id' => $newSuperAdmin->user_id,
        ]);
    }

    public function deleteNucleus(Nucleus $nucleus, User $actor): void
    {
        Gate::forUser($actor)->authorize('delete', $nucleus);

        $nucleusId = $nucleus->id;
        $nucleus->delete();

        Log::warning('nucleus.deleted', [
            'nucleus_id' => $nucleusId,
            'actor_id' => $actor->id,
        ]);
    }
}
