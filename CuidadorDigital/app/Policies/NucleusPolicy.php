<?php

namespace App\Policies;

use App\Enums\NucleusPermission;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;

class NucleusPolicy
{
    public function view(User $user, Nucleus $nucleus): bool
    {
        return $user->membershipFor($nucleus) !== null;
    }

    public function confirmDose(User $user, Nucleus $nucleus): bool
    {
        $membership = $user->membershipFor($nucleus);

        if ($membership === null) {
            return false;
        }

        if ($membership->permission->canEdit()) {
            return true;
        }

        return $user->isPatient() && $nucleus->patient_id === $user->id;
    }

    public function resolveNotification(User $user, Nucleus $nucleus): bool
    {
        $membership = $user->membershipFor($nucleus);

        return $membership !== null && $membership->permission->canEdit();
    }

    public function interactOwnDoseNotification(User $user, Nucleus $nucleus): bool
    {
        return $this->confirmDose($user, $nucleus);
    }

    public function manageMedications(User $user, Nucleus $nucleus): bool
    {
        return $this->hasEditPermission($user, $nucleus);
    }

    public function manageSchedules(User $user, Nucleus $nucleus): bool
    {
        return $this->hasEditPermission($user, $nucleus);
    }

    public function manageChannels(User $user, Nucleus $nucleus): bool
    {
        return $this->hasEditPermission($user, $nucleus);
    }

    public function manageMetrics(User $user, Nucleus $nucleus): bool
    {
        return $this->hasEditPermission($user, $nucleus);
    }

    public function manageConfig(User $user, Nucleus $nucleus): bool
    {
        return $this->hasFullPermission($user, $nucleus);
    }

    public function createInvite(User $user, Nucleus $nucleus): bool
    {
        return $this->hasFullPermission($user, $nucleus);
    }

    public function manageMember(User $user, Nucleus $nucleus, NucleusMember $target): bool
    {
        if ($target->nucleus_id !== $nucleus->id || $target->user_id === $user->id) {
            return false;
        }

        if ($target->is_super_admin) {
            return false;
        }

        if ($target->permission === NucleusPermission::Full) {
            return $user->isSuperAdminOf($nucleus);
        }

        return $this->hasFullPermission($user, $nucleus);
    }

    public function transferSuperAdmin(User $user, Nucleus $nucleus, NucleusMember $target): bool
    {
        return $user->isSuperAdminOf($nucleus)
            && $target->nucleus_id === $nucleus->id
            && $target->user_id !== $user->id;
    }

    public function delete(User $user, Nucleus $nucleus): bool
    {
        return $user->isSuperAdminOf($nucleus);
    }

    private function hasEditPermission(User $user, Nucleus $nucleus): bool
    {
        $membership = $user->membershipFor($nucleus);

        return $membership !== null && $membership->permission->canEdit();
    }

    private function hasFullPermission(User $user, Nucleus $nucleus): bool
    {
        $membership = $user->membershipFor($nucleus);

        return $membership !== null && $membership->permission->isFull();
    }
}
