<?php

use App\Http\Controllers\Booking\AppointmentController;
use App\Http\Controllers\Booking\CalendarFileController;
use App\Http\Controllers\Booking\IntakeController;
use App\Http\Controllers\Booking\MessageController;
use App\Http\Controllers\Booking\ServiceController;
use App\Http\Controllers\Booking\VisitorLoginController;
use App\Http\Controllers\Booking\VisitsController;
use App\Http\Middleware\BookingIsOpen;
use App\Http\Middleware\VisitIsToCome;
use App\Support\AppointmentLink;
use Illuminate\Support\Facades\Route;

Route::middleware(BookingIsOpen::class)->group(function () {
    Route::get('book', [ServiceController::class, 'index'])->name('services.index');
    Route::get('book/{service}', [ServiceController::class, 'show'])->name('services.show');
    Route::get('book/{service}/details', [AppointmentController::class, 'create'])->name('appointments.create');

    // One at a time per visitor, so that a second tap finds the appointment that the first one made.
    Route::post('book/{service}', [AppointmentController::class, 'store'])->name('appointments.store')->block();

    Route::get('contact', [MessageController::class, 'create'])->name('messages.create');
    Route::post('contact', [MessageController::class, 'store'])->name('messages.store')->block();

    Route::get('visits', [VisitsController::class, 'index'])->name('visits.index');
    Route::post('visits', [VisitsController::class, 'store'])->name('visits.store')->block();
    Route::delete('visits', [VisitorLoginController::class, 'destroy'])->name('visits.logout');
    Route::get('visits/{code}', [VisitorLoginController::class, 'create'])->name('visits.login');
    Route::post('visits/{code}', [VisitorLoginController::class, 'store'])->name('visits.login.store');
});

// Whoever has an appointment keeps its page, also when booking closes. The link is all they need, so opening one
// never changes anything: programs that check emails open every link in them.
Route::middleware([AppointmentLink::SIGNED, VisitIsToCome::class])->group(function () {
    Route::get('appointments/{appointment}', [AppointmentController::class, 'show'])->name('appointments.show');
    Route::get('appointments/{appointment}/edit', [AppointmentController::class, 'edit'])->name('appointments.edit');
    Route::get('appointments/{appointment}/calendar', CalendarFileController::class)->name('appointments.calendar');
    Route::get('appointments/{appointment}/questions', [IntakeController::class, 'create'])->name('appointments.intake');
    Route::post('appointments/{appointment}/questions', [IntakeController::class, 'store'])->name('appointments.intake.store')->block();
    Route::put('appointments/{appointment}', [AppointmentController::class, 'update'])->name('appointments.update')->block();
    Route::delete('appointments/{appointment}', [AppointmentController::class, 'destroy'])->name('appointments.destroy')->block();
});
