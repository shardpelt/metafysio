<?php

use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Middleware\LockWhenLeftAlone;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

// Outside RequireSecondFactor: this is where the second factor is set up.
Route::middleware(['auth', LockWhenLeftAlone::class])->group(function () {
    Route::redirect('settings', '/settings/profile');

    // The profile too: who can change the email address can have a new password sent to it.
    Route::middleware(RequirePassword::class)->group(function () {
        Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('settings/security', [SecurityController::class, 'edit'])->name('security.edit');
    });

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
