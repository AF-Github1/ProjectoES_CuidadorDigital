<?php

use App\Http\Controllers\Account\ActiveNucleusController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Biometric\LocationController;
use App\Http\Controllers\Biometric\MetricConfigController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\ReportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LiveStateController;
use App\Http\Controllers\Medication\DoseConfirmationController;
use App\Http\Controllers\Medication\MedicationController;
use App\Http\Controllers\Medication\MedicationPackageController;
use App\Http\Controllers\Medication\ScheduleController;
use App\Http\Controllers\Notification\NotificationController;
use App\Http\Controllers\Nucleus\InviteController;
use App\Http\Controllers\Nucleus\NucleusController;
use App\Http\Controllers\Nucleus\NucleusMemberController;
use App\Http\Controllers\Settings\ChannelController;
use App\Http\Controllers\Settings\NucleusConfigController;
use App\Http\Controllers\Settings\SettingsController;
use App\Http\Controllers\Settings\SuperAdminAccountController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('home');
    }

    return view('landing');
})->name('landing');

Route::view('/termos', 'legal.terms')->name('legal.terms');
Route::view('/privacidade', 'legal.privacy')->name('legal.privacy');
Route::view('/sobre', 'legal.about')->name('legal.about');

Route::get('/convites/{token}', [InviteController::class, 'show'])->name('invites.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/registo', [RegisterController::class, 'create'])->name('register');
    Route::post('/registo', [RegisterController::class, 'store'])->name('register.store');

    Route::get('/recuperar-palavra-passe', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/recuperar-palavra-passe', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/redefinir-palavra-passe/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/redefinir-palavra-passe', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LogoutController::class, 'destroy'])->name('logout');
    Route::get('/inicio', [HomeController::class, 'index'])->name('home');
    Route::get('/nucleos', [ActiveNucleusController::class, 'index'])->name('nuclei.index');
    Route::post('/nucleo/selecionar', [ActiveNucleusController::class, 'store'])->name('nucleus.switch');

    Route::post('/convites/codigo', [InviteController::class, 'acceptByCode'])->name('invites.accept-code');
    Route::post('/convites/{token}/aceitar', [InviteController::class, 'accept'])->name('invites.accept');

    Route::get('/definicoes/perfil', [ProfileController::class, 'edit'])->name('settings.profile.edit');
    Route::patch('/definicoes/perfil', [ProfileController::class, 'update'])->name('settings.profile.update');
    Route::patch('/definicoes/palavra-passe', [ProfileController::class, 'updatePassword'])->name('settings.password.update');

    Route::middleware('nucleus.member')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
        Route::get('/dashboard/exportar-csv', [ReportController::class, 'csv'])->name('dashboard.export.csv');
        Route::get('/dashboard/relatorio', [ReportController::class, 'visual'])->name('dashboard.export.visual');

        Route::get('/notificacoes', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notificacoes/lote', [NotificationController::class, 'bulkUpdate'])->name('notifications.bulk-update');
        Route::patch('/notificacoes/{notification}', [NotificationController::class, 'update'])
            ->whereNumber('notification')
            ->name('notifications.update');

        Route::get('/definicoes', [SettingsController::class, 'index'])->name('settings.index');
        Route::get('/definicoes/conta-utente', [SuperAdminAccountController::class, 'edit'])->name('settings.patient-account.edit');
        Route::patch('/definicoes/conta-utente', [SuperAdminAccountController::class, 'update'])->name('settings.patient-account.update');
        Route::get('/definicoes/notificacoes', [NucleusConfigController::class, 'edit'])->name('settings.notifications.edit');
        Route::patch('/definicoes/notificacoes', [NucleusConfigController::class, 'update'])->name('settings.notifications.update');
        Route::get('/definicoes/membros', [NucleusMemberController::class, 'index'])->name('settings.members.index');
        Route::get('/definicoes/convidar', [InviteController::class, 'index'])->name('settings.invites.index');
        Route::get('/definicoes/canais', [ChannelController::class, 'index'])->name('settings.channels.index');
        Route::post('/definicoes/canais', [ChannelController::class, 'store'])->name('settings.channels.store');
        Route::post('/definicoes/canais/{channel}/testar', [ChannelController::class, 'test'])
            ->whereNumber('channel')
            ->name('settings.channels.test');
        Route::delete('/definicoes/canais/{channel}', [ChannelController::class, 'destroy'])
            ->whereNumber('channel')
            ->name('settings.channels.destroy');
        Route::get('/definicoes/exportar', [SettingsController::class, 'exportJson'])->name('settings.export');

        Route::get('/inventario', [MedicationController::class, 'index'])->name('inventory.index');
        Route::get('/inventario/novo', [MedicationController::class, 'create'])->name('inventory.create');
        Route::post('/inventario', [MedicationController::class, 'store'])->name('inventory.store');
        Route::patch('/inventario/{medication}', [MedicationController::class, 'update'])
            ->whereNumber('medication')
            ->name('inventory.update');
        Route::delete('/inventario/{medication}', [MedicationController::class, 'destroy'])
            ->whereNumber('medication')
            ->name('inventory.destroy');

        Route::post('/inventario/{medication}/embalagens', [MedicationPackageController::class, 'store'])
            ->whereNumber('medication')
            ->name('inventory.packages.store');
        Route::patch('/inventario/{medication}/embalagens/{package}', [MedicationPackageController::class, 'update'])
            ->whereNumber('medication')
            ->whereNumber('package')
            ->name('inventory.packages.update');
        Route::delete('/inventario/{medication}/embalagens/{package}', [MedicationPackageController::class, 'destroy'])
            ->whereNumber('medication')
            ->whereNumber('package')
            ->name('inventory.packages.destroy');

        Route::get('/regimes/novo', [ScheduleController::class, 'create'])->name('schedules.create');
        Route::post('/regimes', [ScheduleController::class, 'store'])->name('schedules.store');
        Route::patch('/regimes/{schedule}', [ScheduleController::class, 'update'])
            ->whereNumber('schedule')
            ->name('schedules.update');
        Route::delete('/regimes/{schedule}', [ScheduleController::class, 'destroy'])
            ->whereNumber('schedule')
            ->name('schedules.destroy');

        Route::post('/tomas/{doseLog}/confirmar', [DoseConfirmationController::class, 'store'])
            ->whereNumber('doseLog')
            ->name('doses.confirm');

        Route::get('/metricas/nova', [MetricConfigController::class, 'create'])->name('metrics.create');
        Route::post('/metricas', [MetricConfigController::class, 'store'])->name('metrics.store');
        Route::patch('/metricas/{metricConfig}', [MetricConfigController::class, 'update'])
            ->whereNumber('metricConfig')
            ->name('metrics.update');
        Route::delete('/metricas/{metricConfig}', [MetricConfigController::class, 'destroy'])
            ->whereNumber('metricConfig')
            ->name('metrics.destroy');

        Route::get('/localizacoes', [LocationController::class, 'index'])->name('locations.index');
    });

    Route::middleware('nucleus.member')
        ->prefix('nucleos/{nucleus}')
        ->whereNumber('nucleus')
        ->name('nuclei.')
        ->group(function () {
            Route::get('/snapshot-hoje', [HomeController::class, 'todaySnapshot'])->name('today-snapshot');
            Route::get('/estado-vivo', [LiveStateController::class, 'show'])->name('live-state');

            Route::post('/convites', [InviteController::class, 'store'])->name('invites.store');
            Route::delete('/convites/{invite}', [InviteController::class, 'destroy'])
                ->whereNumber('invite')
                ->name('invites.destroy');

            Route::patch('/membros/{member}', [NucleusMemberController::class, 'update'])
                ->whereNumber('member')
                ->name('members.update');
            Route::delete('/membros/{member}', [NucleusMemberController::class, 'destroy'])
                ->whereNumber('member')
                ->name('members.destroy');
            Route::post('/membros/{member}/transferir-super-admin', [NucleusMemberController::class, 'transferSuperAdmin'])
                ->whereNumber('member')
                ->name('super-admin.transfer');

            Route::delete('/', [NucleusController::class, 'destroy'])->name('destroy');
        });
});
