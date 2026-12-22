<?php

use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\SpecialtyController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('specialties/{specialty:slug}', [SpecialtyController::class, 'show'])->name('specialties.show');
