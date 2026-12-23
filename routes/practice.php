<?php

use App\Http\Controllers\Practice\AppointmentController;
use App\Http\Controllers\Practice\AppointmentEpisodeController;
use App\Http\Controllers\Practice\AppointmentPatientController;
use App\Http\Controllers\Practice\AppointmentStatusController;
use App\Http\Controllers\Practice\AuditController;
use App\Http\Controllers\Practice\CalendarController;
use App\Http\Controllers\Practice\CampaignController;
use App\Http\Controllers\Practice\ComplaintController;
use App\Http\Controllers\Practice\EpisodeController;
use App\Http\Controllers\Practice\ExtraHoursController;
use App\Http\Controllers\Practice\MessageController;
use App\Http\Controllers\Practice\OpeningHoursController;
use App\Http\Controllers\Practice\PatientController;
use App\Http\Controllers\Practice\PatientErasureController;
use App\Http\Controllers\Practice\PatientExportController;
use App\Http\Controllers\Practice\PatientSearchController;
use App\Http\Controllers\Practice\QuestionnaireController;
use App\Http\Controllers\Practice\ServiceController;
use App\Http\Controllers\Practice\SpecialtyController;
use App\Http\Controllers\Practice\StaffController;
use App\Http\Controllers\Practice\TextController;
use App\Http\Controllers\Practice\TimeOffController;
use App\Http\Controllers\Practice\TodayController;
use App\Http\Middleware\AsStaffSawIt;
use App\Http\Middleware\LogLook;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

// Which role opens which gate: App\Providers\AppServiceProvider.

// Where a login starts, so it sends who may not see it to a page of their own.
Route::get('/', TodayController::class)->middleware(LogLook::class)->name('today');

Route::middleware(['can:patients', LogLook::class])->group(function () {
    Route::get('calendar', CalendarController::class)->name('calendar');
    Route::resource('appointments', AppointmentController::class)->except(['index', 'destroy'])->middlewareFor('update', AsStaffSawIt::class);
    Route::put('appointments/{appointment}/status', [AppointmentStatusController::class, 'update'])->middleware(AsStaffSawIt::class)->name('appointments.status.update');

    Route::singleton('appointments.patient', AppointmentPatientController::class)->only(['edit', 'update']);

    Route::resource('patients', PatientController::class);
    Route::post('patients/search', PatientSearchController::class)->name('patients.search');

    Route::get('patients/{patient}/export', PatientExportController::class)->name('patients.export');
    Route::resource('patients.erasure', PatientErasureController::class)->only(['create', 'store'])->middleware(['can:staff', RequirePassword::class]);
    Route::resource('patients.episodes', EpisodeController::class)->shallow()->except(['index']);
    Route::put('appointments/{appointment}/episode', [AppointmentEpisodeController::class, 'update'])->name('appointments.episode.update');

    Route::resource('messages', MessageController::class)->only(['index', 'destroy']);

    Route::singleton('hours', OpeningHoursController::class)->only(['edit', 'update']);
    Route::resource('time-off', TimeOffController::class)->only(['store', 'destroy']);
    Route::resource('extra-hours', ExtraHoursController::class)->only(['store', 'destroy'])->parameters(['extra-hours' => 'extraHours']);
});

Route::middleware('can:site')->group(function () {
    Route::resource('services', ServiceController::class)->except(['show', 'destroy']);
    Route::resource('questionnaires', QuestionnaireController::class)->except(['show', 'destroy']);
    Route::resource('complaints', ComplaintController::class)->except(['show', 'destroy']);
    Route::resource('specialties', SpecialtyController::class)->except(['show', 'destroy']);

    Route::resource('texts', TextController::class)->only(['index', 'edit', 'update'])
        ->parameters(['texts' => 'group'])
        ->whereIn('group', array_keys(config('texts')));

    Route::resource('campaigns', CampaignController::class)->only(['index']);
});

Route::middleware('can:staff')->group(function () {
    Route::resource('staff', StaffController::class)->except(['show', 'destroy'])
        ->middlewareFor(['create', 'store', 'edit', 'update'], RequirePassword::class);
    Route::resource('audit', AuditController::class)->only(['index']);
});
