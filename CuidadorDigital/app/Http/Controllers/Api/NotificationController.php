<?php

namespace App\Http\Controllers\Api;

use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Notification\UpdateNotificationStatusRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Nucleus;
use App\Models\NucleusNotification;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    public function index(Request $request, Nucleus $nucleus): AnonymousResourceCollection
    {
        Gate::authorize('view', $nucleus);

        $status = $request->query('status');
        $limit = min(100, max(1, (int) $request->query('limit', 25)));

        $items = $nucleus->notifications()
            ->when(
                is_string($status) && in_array($status, ['unread', 'pending', 'resolved'], true),
                fn ($q) => $q->forStatus($status)
            )
            ->orderByDesc('occurred_at')
            ->limit($limit)
            ->get();

        return NotificationResource::collection($items);
    }

    public function update(
        UpdateNotificationStatusRequest $request,
        Nucleus $nucleus,
        NucleusNotification $notification,
    ): NotificationResource {
        if ($notification->nucleus_id !== $nucleus->id) {
            abort(404);
        }

        $user = $request->user();
        $isDoseNotification = in_array($notification->event_type, [
            NotificationType::DoseDue,
            NotificationType::DoseReminder,
            NotificationType::DoseMissed,
            NotificationType::DoseConfirmed,
        ], true);

        if ($isDoseNotification && $user->can('interactOwnDoseNotification', $nucleus)) {
            // Basic patient or edit/full member can interact with own dose alerts.
        } else {
            Gate::authorize('resolveNotification', $nucleus);
        }

        $newStatus = NotificationStatus::from($request->validated('status'));

        $notification->forceFill([
            'status' => $newStatus,
            'resolved_at' => $newStatus === NotificationStatus::Resolved ? now() : null,
            'resolved_by' => $newStatus === NotificationStatus::Resolved ? $user->id : null,
        ])->save();

        DashboardService::forgetForNucleus($nucleus->id);

        return new NotificationResource($notification->fresh());
    }
}
