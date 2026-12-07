<?php

namespace App\Http\Controllers;

use App\Enums\NotificationStatus;
use App\Models\Nucleus;
use App\Services\ActiveNucleusResolver;
use App\Services\NucleusHomeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly ActiveNucleusResolver $nucleusResolver,
        private readonly NucleusHomeService $homeService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activeNucleus = $this->nucleusResolver->resolve($user, $request);
        $nuclei = $user->nuclei()
            ->with([
                'patient',
                'members' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->withCount([
                'notifications as unread_notifications_count' => fn ($q) => $q->where('status', NotificationStatus::Unread->value),
            ])
            ->orderBy('nuclei.name')
            ->get();

        $viewModel = $activeNucleus
            ? $this->homeService->buildViewModel($activeNucleus, $user)
            : null;

        return view('home.index', [
            'user' => $user,
            'activeNucleus' => $activeNucleus,
            'nuclei' => $nuclei,
            'vm' => $viewModel,
        ]);
    }

    public function todaySnapshot(Request $request, Nucleus $nucleus): JsonResponse
    {
        Gate::authorize('view', $nucleus);

        return response()->json(
            $this->homeService->buildTodaySnapshot($nucleus)
        );
    }
}
