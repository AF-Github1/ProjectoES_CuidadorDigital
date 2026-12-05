<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\EquipmentController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\RentalController;
use App\Http\Controllers\Api\SpecificationController;
use App\Http\Controllers\Api\StatusRecordController;
use App\Http\Controllers\Api\TechnicianController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:60,1')->name('api.')->group(function () {
    // Public auth
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('auth.login');

    // Public catalogue read endpoints
    Route::apiResource('equipment', EquipmentController::class)
        ->only(['index', 'show'])
        ->whereNumber('equipment');

    Route::apiResource('categories', CategoryController::class)
        ->only(['index', 'show'])
        ->whereNumber('category');

    Route::apiResource('specifications', SpecificationController::class)
        ->only(['index', 'show'])
        ->whereNumber('specification');

    Route::apiResource('locations', LocationController::class)
        ->only(['index', 'show'])
        ->whereNumber('location');

    // Authenticated endpoints (Sanctum personal access tokens)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');

        // Rentals (shared client + admin read/cancel/return; role-specific mutations)
        Route::get('/rentals', [RentalController::class, 'index'])->name('rentals.index');
        Route::get('/rentals/{rental}', [RentalController::class, 'show'])
            ->whereNumber('rental')
            ->name('rentals.show');
        Route::delete('/rentals/{rental}', [RentalController::class, 'destroy'])
            ->whereNumber('rental')
            ->name('rentals.destroy');
        Route::post('/rentals/{rental}/return', [RentalController::class, 'return'])
            ->whereNumber('rental')
            ->name('rentals.return');

        // Client-only rental actions (can:rent blocks admins with 403)
        Route::middleware('can:rent')->group(function () {
            Route::post('/rentals', [RentalController::class, 'store'])->name('rentals.store');
            Route::post('/rentals/{rental}/pay', [RentalController::class, 'pay'])
                ->whereNumber('rental')
                ->name('rentals.pay');
            Route::post('/rentals/{rental}/extend', [RentalController::class, 'extend'])
                ->whereNumber('rental')
                ->name('rentals.extend');
            Route::post('/rentals/{rental}/support', [RentalController::class, 'support'])
                ->whereNumber('rental')
                ->name('rentals.support');
        });

        // Admin read-only resources
        Route::middleware('can:admin.view')->group(function () {
            Route::apiResource('technicians', TechnicianController::class)
                ->only(['index', 'show'])
                ->whereNumber('technician');

            Route::apiResource('status-records', StatusRecordController::class)
                ->only(['index', 'show'])
                ->parameters(['status-records' => 'status_record'])
                ->whereNumber('status_record');

            Route::apiResource('clients', ClientController::class)
                ->only(['index', 'show'])
                ->whereNumber('client');
        });

        // Admin inventory write resources (full + partial)
        Route::middleware('can:admin.manage-inventory')->group(function () {
            Route::apiResource('equipment', EquipmentController::class)
                ->only(['store', 'update', 'destroy'])
                ->whereNumber('equipment');

            Route::apiResource('categories', CategoryController::class)
                ->only(['store', 'update', 'destroy'])
                ->whereNumber('category');

            Route::apiResource('specifications', SpecificationController::class)
                ->only(['store', 'update', 'destroy'])
                ->whereNumber('specification');

            Route::apiResource('locations', LocationController::class)
                ->only(['store', 'update', 'destroy'])
                ->whereNumber('location');

            Route::apiResource('technicians', TechnicianController::class)
                ->only(['store', 'update', 'destroy'])
                ->whereNumber('technician');

            Route::apiResource('status-records', StatusRecordController::class)
                ->only(['store', 'update', 'destroy'])
                ->parameters(['status-records' => 'status_record'])
                ->whereNumber('status_record');
        });

        // Full-admin-only mutations (force-update rentals + client CRUD + equipment purge)
        Route::middleware('can:admin.force-edit-clients')->group(function () {
            Route::match(['put', 'patch'], '/rentals/{rental}', [RentalController::class, 'update'])
                ->whereNumber('rental')
                ->name('rentals.update');

            Route::apiResource('clients', ClientController::class)
                ->only(['store', 'update', 'destroy'])
                ->whereNumber('client');
        });

        Route::middleware('can:admin.purge-equipment')->group(function () {
            Route::delete('/equipment/{equipment}/purge', [EquipmentController::class, 'purge'])
                ->withTrashed()
                ->whereNumber('equipment')
                ->name('equipment.purge');
        });
    });
});
