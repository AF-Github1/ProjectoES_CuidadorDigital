<?php

namespace App\Http\Controllers\Notification;

use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Notification\UpdateNotificationStatusRequest;
use App\Models\Nucleus;
use App\Models\NucleusNotification;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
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

    public function update(UpdateNotificationStatusRequest $request, NucleusNotification $notification): RedirectResponse|JsonResponse
    {
        $nucleus = $notification->nucleus;
        $user = $request->user();

        if (! $this->canModifyNotification($user, $nucleus, $notification)) {
            Gate::authorize('resolveNotification', $nucleus);
        }

        $newStatus = NotificationStatus::from($request->validated('status'));

        $notification->forceFill([
            'status' => $newStatus,
            'resolved_at' => $newStatus === NotificationStatus::Resolved ? now() : null,
            'resolved_by' => $newStatus === NotificationStatus::Resolved ? $user->id : null,
        ])->save();

        DashboardService::forgetForNucleus($nucleus->id);

        $unreadCount = $nucleus->notifications()
            ->where('status', NotificationStatus::Unread->value)
            ->count();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Estado da notificação atualizado.',
                'id' => $notification->id,
                'status' => $notification->status->value,
                'status_label' => $notification->status->label(),
                'unread_count' => $unreadCount,
            ]);
        }

        return back()->with('status', 'Estado da notificação atualizado.');
    }

    public function bulkUpdate(Request $request): RedirectResponse|JsonResponse
    {
        $nucleus = $this->requireNucleus($request);

        $validated = $request->validate([
            'action' => ['required', 'string', 'in:resolve,clear'],
            'notification_ids' => ['required', 'array', 'min:1'],
            'notification_ids.*' => ['integer'],
        ]);

        $user = $request->user();
        $action = $validated['action'];
        $ids = array_values(array_unique(array_map('intval', $validated['notification_ids'])));

        $items = $nucleus->notifications()
            ->whereIn('id', $ids)
            ->get();

        if ($action === 'clear') {
            Gate::authorize('resolveNotification', $nucleus);

            $deletedIds = $items->pluck('id')->all();
            if ($deletedIds !== []) {
                $nucleus->notifications()->whereIn('id', $deletedIds)->delete();
            }

            DashboardService::forgetForNucleus($nucleus->id);

            $unreadCount = $nucleus->notifications()
                ->where('status', NotificationStatus::Unread->value)
                ->count();

            $count = count($deletedIds);
            $message = $count === 1
                ? '1 notificação limpa com sucesso.'
                : "{$count} notificações limpas com sucesso.";

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'action' => 'clear',
                    'affected_ids' => $deletedIds,
                    'unread_count' => $unreadCount,
                ]);
            }

            return back()->with('status', $message);
        }

        $resolvedIds = [];
        $now = now();

        foreach ($items as $item) {
            if (! $this->canModifyNotification($user, $nucleus, $item)) {
                continue;
            }

            $item->forceFill([
                'status' => NotificationStatus::Resolved,
                'resolved_at' => $now,
                'resolved_by' => $user->id,
            ])->save();

            $resolvedIds[] = $item->id;
        }

        if ($resolvedIds === [] && $items->isNotEmpty()) {
            abort(403, 'Não tem permissão para resolver as notificações selecionadas.');
        }

        DashboardService::forgetForNucleus($nucleus->id);

        $unreadCount = $nucleus->notifications()
            ->where('status', NotificationStatus::Unread->value)
            ->count();

        $count = count($resolvedIds);
        $message = $count === 1
            ? '1 notificação marcada como resolvida.'
            : "{$count} notificações marcadas como resolvidas.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'action' => 'resolve',
                'affected_ids' => $resolvedIds,
                'status' => NotificationStatus::Resolved->value,
                'status_label' => NotificationStatus::Resolved->label(),
                'unread_count' => $unreadCount,
            ]);
        }

        return back()->with('status', $message);
    }

    private function canModifyNotification(User $user, Nucleus $nucleus, NucleusNotification $notification): bool
    {
        if ($user->can('resolveNotification', $nucleus)) {
            return true;
        }

        $isDoseNotification = in_array($notification->event_type, [
            NotificationType::DoseDue,
            NotificationType::DoseReminder,
            NotificationType::DoseMissed,
            NotificationType::DoseConfirmed,
        ], true);

        return $isDoseNotification && $user->can('interactOwnDoseNotification', $nucleus);
    }
}
