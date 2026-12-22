<?php

use App\Http\Controllers\Booking\AppointmentController;
use App\Http\Controllers\Booking\ServiceController;
use App\Http\Middleware\BookingIsOpen;
use Illuminate\Support\Facades\Route;

Route::middleware(BookingIsOpen::class)->group(function () {
    Route::get('book', [ServiceController::class, 'index'])->name('services.index');
    Route::get('book/{service}', [ServiceController::class, 'show'])->name('services.show');
    Route::get('book/{service}/details', [AppointmentController::class, 'create'])->name('appointments.create');

    // One at a time per visitor, so that a second tap finds the appointment that the first one made.
    Route::post('book/{service}', [AppointmentController::class, 'store'])->name('appointments.store')->block();
});

// Whoever has an appointment keeps its page, also when booking closes.
Route::get('appointments/{appointment}', [AppointmentController::class, 'show'])->name('appointments.show')
    ->middleware('signed');
