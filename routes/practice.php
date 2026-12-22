<?php

use App\Http\Controllers\Practice\OpeningHoursController;
use App\Http\Controllers\Practice\ServiceController;
use App\Http\Controllers\Practice\SpecialtyController;
use App\Http\Controllers\Practice\TextController;
use App\Http\Controllers\Practice\TimeOffController;
use App\Http\Controllers\Practice\TodayController;
use Illuminate\Support\Facades\Route;

Route::get('/', TodayController::class)->name('today');

Route::singleton('hours', OpeningHoursController::class)->only(['edit', 'update']);
Route::resource('time-off', TimeOffController::class)->only(['store', 'destroy']);

Route::resource('services', ServiceController::class)->except(['show', 'destroy']);
Route::resource('specialties', SpecialtyController::class)->except(['show', 'destroy']);

Route::resource('texts', TextController::class)->only(['index', 'edit', 'update'])
    ->parameters(['texts' => 'group'])
    ->whereIn('group', array_keys(config('texts')));
