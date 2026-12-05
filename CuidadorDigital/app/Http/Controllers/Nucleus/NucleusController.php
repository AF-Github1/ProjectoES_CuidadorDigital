<?php

namespace App\Http\Controllers\Nucleus;

use App\Http\Controllers\Controller;
use App\Models\Nucleus;
use App\Services\ActiveNucleusResolver;
use App\Services\NucleusMemberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NucleusController extends Controller
{
    public function __construct(
        private readonly NucleusMemberService $memberService,
    ) {}

    public function destroy(Request $request, Nucleus $nucleus): RedirectResponse
    {
        $this->memberService->deleteNucleus($nucleus, $request->user());

        if ($request->session()->get(ActiveNucleusResolver::SESSION_KEY) === $nucleus->id) {
            $request->session()->forget(ActiveNucleusResolver::SESSION_KEY);
        }

        return redirect()
            ->route('home')
            ->with('status', 'Núcleo eliminado com sucesso.');
    }
}
