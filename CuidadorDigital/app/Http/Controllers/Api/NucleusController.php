<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NucleusResource;
use App\Models\Nucleus;
use App\Services\NucleusMemberService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class NucleusController extends Controller
{
    public function __construct(
        private readonly NucleusMemberService $memberService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $nuclei = $request->user()
            ->nuclei()
            ->with('config')
            ->orderBy('nuclei.id')
            ->get();

        return NucleusResource::collection($nuclei);
    }

    public function destroy(Request $request, Nucleus $nucleus): Response
    {
        $this->memberService->deleteNucleus($nucleus, $request->user());

        return response()->noContent();
    }
}
