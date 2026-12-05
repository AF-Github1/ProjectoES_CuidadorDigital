<?php

use App\Http\Controllers\Account\ActiveNucleusController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('home');
    }

    return view('landing');
})->name('landing');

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
    Route::post('/nucleo/selecionar', [ActiveNucleusController::class, 'store'])->name('nucleus.switch');

    Route::get('/definicoes/perfil', [ProfileController::class, 'edit'])->name('settings.profile.edit');
    Route::patch('/definicoes/perfil', [ProfileController::class, 'update'])->name('settings.profile.update');
    Route::patch('/definicoes/palavra-passe', [ProfileController::class, 'updatePassword'])->name('settings.password.update');
});
