<?php
// routes/settings.php

use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\TwoFactorAuthenticationController;
use App\Http\Controllers\ThemePreferenceController;

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {

    Route::redirect(
        'settings',
        '/settings/profile'
    );

    Route::get(
        'settings/profile',
        [ProfileController::class, 'edit']
    )->name('profile.edit');

    Route::patch(
        'settings/profile',
        [ProfileController::class, 'update']
    )->name('profile.update');

    Route::delete(
        'settings/profile',
        [ProfileController::class, 'destroy']
    )->name('profile.destroy');


    Route::get(
        'settings/password',
        [PasswordController::class, 'edit']
    )->name('user-password.edit');


    Route::get(
        'settings/appearance',
        function () {
            return Inertia::render(
                'settings/Appearance'
            );
        }
    )->name('appearance.edit');


    /*
    |--------------------------------------------------------------------------
    | Guardar apariencia por usuario
    |--------------------------------------------------------------------------
    */

    Route::patch(
        'settings/appearance/preferences',
        [ThemePreferenceController::class, 'update']
    )->name('appearance.preferences.update');


    Route::get(
        'settings/two-factor',
        [TwoFactorAuthenticationController::class, 'show']
    )->name('two-factor.show');
});