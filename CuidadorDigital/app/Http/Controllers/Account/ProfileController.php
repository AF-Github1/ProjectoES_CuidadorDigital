<?php

namespace App\Http\Controllers\Account;

use App\Enums\NucleusPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $this->ensureCanManageOwnAccount($request->user());

        return view('settings.profile', [
            'user' => $request->user(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManageOwnAccount($user);
        $user->update($request->validated());

        Log::info('account.profile_updated', ['user_id' => $user->id]);

        return redirect()
            ->route('settings.profile.edit')
            ->with('status', 'Perfil atualizado com sucesso.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanManageOwnAccount($user);
        $user->update([
            'password' => $request->validated('password'),
        ]);

        Log::info('account.password_updated', ['user_id' => $user->id]);

        return redirect()
            ->route('settings.profile.edit')
            ->with('status', 'Palavra-passe atualizada com sucesso.');
    }

    private function ensureCanManageOwnAccount(User $user): void
    {
        if (! $user->isPatient()) {
            return;
        }

        $nucleus = $user->nuclei()->first();
        $membership = $nucleus ? $user->membershipFor($nucleus) : null;

        if ($membership !== null && $membership->permission === NucleusPermission::Basic) {
            abort(403, 'As definições da sua conta são geridas pelo Super Administrador do núcleo.');
        }
    }
}
