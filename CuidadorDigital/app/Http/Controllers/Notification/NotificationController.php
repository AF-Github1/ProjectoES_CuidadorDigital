<?php

namespace App\Http\Controllers\Notification;

use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Notification\UpdateNotificationStatusRequest;
use App\Models\Nucleus;
use App\Models\NucleusNotification;
use App\Services\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');
        $statusFilter = $request->query('status');
        $typeFilter = $request->query('type');
        $onlyAlerts = $request->boolean('alerts');

        $validTypes = array_map(static fn (NotificationType $t): string => $t->value, NotificationType::cases());

        $notifications = $nucleus
            ? $nucleus->notifications()
                ->when(
                    is_string($statusFilter) && in_array($statusFilter, ['unread', 'pending', 'resolved'], true),
                    fn ($q) => $q->forStatus($statusFilter)
                )
                ->when(
                    is_string($typeFilter) && in_array($typeFilter, $validTypes, true),
                    fn ($q) => $q->where('event_type', $typeFilter)
                )
                ->when($onlyAlerts, fn ($q) => $q->alerts())
                ->orderByDesc('occurred_at')
                ->paginate(15)
                ->withQueryString()
            : null;

        return view('notifications.index', [
            'nucleus' => $nucleus,
            'notifications' => $notifications,
            'statusFilter' => is_string($statusFilter) ? $statusFilter : '',
            'typeFilter' => is_string($typeFilter) ? $typeFilter : '',
            'onlyAlerts' => $onlyAlerts,
        ]);
    }

    public function update(UpdateNotificationStatusRequest $request, NucleusNotification $notification): RedirectResponse
    {
        $nucleus = $notification->nucleus;
        $user = $request->user();

        $isDoseNotification = in_array($notification->event_type, [
            NotificationType::DoseDue,
            NotificationType::DoseReminder,
            NotificationType::DoseMissed,
            NotificationType::DoseConfirmed,
        ], true);

        if ($isDoseNotification && $user->can('interactOwnDoseNotification', $nucleus)) {
            // Basic patient or editor/full can resolve own dose notifications.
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

        return back()->with('status', 'Estado da notificação atualizado.');
    }
}
