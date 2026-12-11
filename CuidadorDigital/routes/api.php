<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChannelController;
use App\Http\Controllers\Api\ConsumptionController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceTelemetryController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\InviteController;
use App\Http\Controllers\Api\LiveStateController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\MedicationController;
use App\Http\Controllers\Api\MetricConfigController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\NucleusConfigController;
use App\Http\Controllers\Api\NucleusController;
use App\Http\Controllers\Api\NucleusMemberController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ScheduleController;
use Illuminate\Support\Facades\Route;

# Operational health check (app, RDS MySQL, cache, SQS)
Route::get('/health', HealthController::class)->name('api.health');

# Experience API (/api/v1/*) — client-facing REST API (38 endpoints)
Route::prefix('v1')->name('api.v1.')->group(function () {
    # Public authentication (issues Laravel Sanctum Bearer tokens)
    Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

    # Authenticated user endpoints (Sanctum Bearer token, 60 req/min)
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
        # Current user profile & token revocation
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        # Nuclei listing, deletion (Super Admin), and invite acceptance
        Route::get('/nuclei', [NucleusController::class, 'index'])->name('nuclei.index');
        Route::delete('/nuclei/{nucleus}', [NucleusController::class, 'destroy'])
            ->whereNumber('nucleus')
            ->name('nuclei.destroy');

        Route::post('/nuclei/invites/{token}/accept', [InviteController::class, 'accept'])->name('invites.accept');

        # Nucleus-scoped resources (authorized per-nucleus via NucleusPolicy)
        Route::prefix('nuclei/{nucleus}')->whereNumber('nucleus')->group(function () {
            # Nucleus notification & timeout configuration
            Route::get('/config', [NucleusConfigController::class, 'show'])->name('nuclei.config.show');
            Route::patch('/config', [NucleusConfigController::class, 'update'])->name('nuclei.config.update');

            # Dashboard analytics & CSV/JSON report export
            Route::get('/dashboard', [DashboardController::class, 'show'])->name('nuclei.dashboard');
            Route::get('/reports/export', [ReportController::class, 'export'])->name('nuclei.reports.export');

            # Invite generation (Full / Super Admin)
            Route::post('/invites', [InviteController::class, 'store'])->name('nuclei.invites.store');

            # Member permissions, removal, and Super Admin transfer
            Route::get('/members', [NucleusMemberController::class, 'index'])->name('nuclei.members.index');
            Route::patch('/members/{user}', [NucleusMemberController::class, 'update'])
                ->whereNumber('user')
                ->name('nuclei.members.update');
            Route::delete('/members/{user}', [NucleusMemberController::class, 'destroy'])
                ->whereNumber('user')
                ->name('nuclei.members.destroy');
            Route::post('/super-admin/transfer', [NucleusMemberController::class, 'transferSuperAdmin'])
                ->name('nuclei.super-admin.transfer');

            # External alert channels (email via SES, signed webhooks)
            Route::get('/channels', [ChannelController::class, 'index'])->name('nuclei.channels.index');
            Route::post('/channels', [ChannelController::class, 'store'])->name('nuclei.channels.store');
            Route::delete('/channels/{channel}', [ChannelController::class, 'destroy'])
                ->whereNumber('channel')
                ->name('nuclei.channels.destroy');

            # Monitored biometric configurations & reading history
            Route::get('/metrics', [MetricConfigController::class, 'index'])->name('nuclei.metrics.index');
            Route::post('/metrics', [MetricConfigController::class, 'store'])->name('nuclei.metrics.store');
            Route::patch('/metrics/{metricConfig}', [MetricConfigController::class, 'update'])
                ->whereNumber('metricConfig')
                ->name('nuclei.metrics.update');
            Route::delete('/metrics/{metricConfig}', [MetricConfigController::class, 'destroy'])
                ->whereNumber('metricConfig')
                ->name('nuclei.metrics.destroy');
            Route::get('/metrics/records', [MetricConfigController::class, 'records'])->name('nuclei.metrics.records');

            # Nucleus notifications & status resolution
            Route::get('/notifications', [NotificationController::class, 'index'])->name('nuclei.notifications.index');
            Route::patch('/notifications/{notification}', [NotificationController::class, 'update'])
                ->whereNumber('notification')
                ->name('nuclei.notifications.update');

            # Medication inventory CRUD
            Route::get('/meds', [MedicationController::class, 'index'])->name('nuclei.meds.index');
            Route::post('/meds', [MedicationController::class, 'store'])->name('nuclei.meds.store');
            Route::patch('/meds/{medication}', [MedicationController::class, 'update'])
                ->whereNumber('medication')
                ->name('nuclei.meds.update');
            Route::delete('/meds/{medication}', [MedicationController::class, 'destroy'])
                ->whereNumber('medication')
                ->name('nuclei.meds.destroy');

            # Medication schedules CRUD & dose consumption confirmation
            Route::get('/schedules', [ScheduleController::class, 'index'])->name('nuclei.schedules.index');
            Route::post('/schedules', [ScheduleController::class, 'store'])->name('nuclei.schedules.store');
            Route::patch('/schedules/{schedule}', [ScheduleController::class, 'update'])
                ->whereNumber('schedule')
                ->name('nuclei.schedules.update');
            Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])
                ->whereNumber('schedule')
                ->name('nuclei.schedules.destroy');

            Route::post('/schedules/{schedule}/consumption', [ConsumptionController::class, 'store'])
                ->whereNumber('schedule')
                ->name('nuclei.schedules.consumption');

            # Offline daily snapshot & real-time polling state
            Route::get('/today-snapshot', [LiveStateController::class, 'todaySnapshot'])->name('nuclei.today-snapshot');
            Route::get('/live-state', [LiveStateController::class, 'liveState'])->name('nuclei.live-state');
        });

        # Patient GPS location history
        Route::get('/patients/{patient}/locations', [LocationController::class, 'index'])
            ->whereNumber('patient')
            ->name('patients.locations.index');
    });
});

# Process API (/api/process/*) — domain orchestration & IoT ingestion (7 endpoints)
Route::prefix('process')->name('api.process.')->group(function () {
    # Registration & login process endpoints
    Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

    # Medication, schedule, and dose consumption process endpoints (Sanctum)
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->prefix('nuclei/{nucleus}')->whereNumber('nucleus')->group(function () {
        Route::post('/meds', [MedicationController::class, 'store'])->name('nuclei.meds.store');
        Route::post('/schedules', [ScheduleController::class, 'store'])->name('nuclei.schedules.store');
        Route::post('/schedules/{schedule}/consumption', [ConsumptionController::class, 'store'])
            ->whereNumber('schedule')
            ->name('nuclei.schedules.consumption');
    });

    # IoT device telemetry ingestion (X-Device-Token header or Sanctum)
    Route::middleware(['device.or.sanctum', 'throttle:60,1'])->prefix('patients/{patient}')->whereNumber('patient')->group(function () {
        Route::post('/metrics', [DeviceTelemetryController::class, 'storeMetric'])->name('patients.metrics.store');
        Route::post('/locations', [DeviceTelemetryController::class, 'storeLocation'])->name('patients.locations.store');
    });
});

# System / Data layer: implemented internally via Eloquent Models (app/Models/*)
# and Domain Services (app/Services/*) directly over RDS MySQL instead of
# exposing generic /system/db/{table} HTTP endpoints.
