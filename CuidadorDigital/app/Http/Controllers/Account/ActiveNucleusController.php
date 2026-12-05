<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\SwitchNucleusRequest;
use App\Models\Nucleus;
use App\Services\ActiveNucleusResolver;
use Illuminate\Http\RedirectResponse;

class ActiveNucleusController extends Controller
{
    public function __construct(
        private readonly ActiveNucleusResolver $nucleusResolver,
    ) {}

    public function store(SwitchNucleusRequest $request): RedirectResponse
    {
        $nucleus = Nucleus::findOrFail($request->validated('nucleus_id'));

        $this->nucleusResolver->switchTo($request->user(), $nucleus, $request);

        return redirect()
            ->route('home')
            ->with('status', "Núcleo ativo alterado para {$nucleus->name}.");
    }
}
