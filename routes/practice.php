<?php

use App\Http\Controllers\Practice\ServiceController;
use App\Http\Controllers\Practice\TodayController;
use Illuminate\Support\Facades\Route;

Route::get('/', TodayController::class)->name('today');

Route::resource('services', ServiceController::class)->except(['show', 'destroy']);
