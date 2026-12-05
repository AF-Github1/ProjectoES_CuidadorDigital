<?php

namespace App\Services;

use App\Exceptions\NucleusPermissionException;
use App\Models\Nucleus;
use App\Models\User;
use Illuminate\Http\Request;

class ActiveNucleusResolver
{
    public const SESSION_KEY = 'active_nucleus_id';

    public function resolve(User $user, Request $request): ?Nucleus
    {
        $sessionNucleusId = $request->session()->get(self::SESSION_KEY);

        if ($sessionNucleusId !== null) {
            $nucleus = $user->nuclei()
                ->where('nuclei.id', $sessionNucleusId)
                ->first();

            if ($nucleus !== null) {
                return $nucleus;
            }
        }

        $fallback = $user->nuclei()
            ->orderBy('nuclei.id')
            ->first();

        if ($fallback !== null) {
            $request->session()->put(self::SESSION_KEY, $fallback->id);
        } else {
            $request->session()->forget(self::SESSION_KEY);
        }

        return $fallback;
    }

    public function switchTo(User $user, Nucleus $nucleus, Request $request): void
    {
        if ($user->membershipFor($nucleus) === null) {
            throw new NucleusPermissionException('Não pertence ao núcleo selecionado.');
        }

        $request->session()->put(self::SESSION_KEY, $nucleus->id);
    }
}
