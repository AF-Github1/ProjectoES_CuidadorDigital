<?php

namespace App\Http\Controllers;

use App\Enums\NotificationStatus;
use App\Models\Nucleus;
use App\Services\NucleusHomeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class LiveStateController extends Controller
{
    public function __construct(
        private readonly NucleusHomeService $homeService,
    ) {}

    public function show(Request $request, Nucleus $nucleus): JsonResponse
    {
        Gate::authorize('view', $nucleus);

        $sinceRaw = $request->query('since');
        $since = is_string($sinceRaw) && $sinceRaw !== ''
            ? Carbon::parse($sinceRaw)
            : null;

        $newNotifications = $nucleus->notifications()
            ->when($since !== null, fn ($query) => $query->where('occurred_at', '>', $since))
            ->orderByDesc('occurred_at')
            ->limit(10)
            ->get()
            ->map(fn ($notification): array => [
                'id' => $notification->id,
                'event_type' => $notification->event_type->value,
                'severity' => $notification->severity->value,
                'message' => $notification->message,
                'status' => $notification->status->value,
                'occurred_at' => $notification->occurred_at->toIso8601String(),
            ])
            ->values();

        $unreadCount = $nucleus->notifications()
            ->where('status', NotificationStatus::Unread->value)
            ->count();

        $vm = $this->homeService->buildViewModel($nucleus, $request->user());
        $heroDose = $vm['heroDose'];

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'unread_count' => $unreadCount,
            'new_notifications' => $newNotifications,
            'hero' => [
                'state' => $vm['heroState'],
                'time' => $heroDose?->scheduled_for?->format('H:i'),
                'medication_name' => $heroDose?->medication?->name,
                'dose_text' => $vm['heroDoseText'],
                'elapsed_label' => $vm['overdueMinutes'] > 0 ? "Há {$vm['overdueMinutes']} min" : null,
                'dose_log_id' => $heroDose?->id,
            ],
            'doses_today' => $vm['doseRows']->map(fn (array $row): array => [
                'id' => $row['model']->id,
                'time' => $row['time'],
                'medication_name' => $row['medication_name'],
                'status' => $row['model']->status->value,
                'status_label' => $row['badge_label'],
            ])->values(),
            'patient_status' => [
                'primary_metric' => $vm['patientStatus']['metric'],
                'location' => $vm['patientStatus']['location'],
                'device_status' => $nucleus->device_status->value,
                'device_label' => $vm['patientStatus']['device_label'],
            ],
        ]);
    }
}
