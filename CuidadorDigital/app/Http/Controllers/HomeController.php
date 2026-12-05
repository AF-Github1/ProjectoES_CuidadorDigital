<?php

namespace App\Http\Controllers;

use App\Services\ActiveNucleusResolver;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly ActiveNucleusResolver $nucleusResolver,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activeNucleus = $this->nucleusResolver->resolve($user, $request);

        return view('home', [
            'user' => $user,
            'activeNucleus' => $activeNucleus,
            'nuclei' => $user->nuclei()->orderBy('nuclei.name')->get(),
        ]);
    }
}
