<?php

use App\Http\Middleware\RequireSecondFactor;
use App\Http\Middleware\SetLocale;
use App\Support\Languages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// One file per surface: who is looking decides what the page may reach (docs/ARCHITECTURE.md).

Route::get('/', fn (Request $request) => to_route('site.home', [
    'locale' => $request->getPreferredLanguage(Languages::codes()),
]))->name('home');

Route::prefix('{locale}')
    ->whereIn('locale', Languages::codes())
    ->middleware(SetLocale::class)
    ->name('site.')
    ->group(__DIR__.'/site.php');

Route::prefix('practice')
    ->middleware(['auth', RequireSecondFactor::class])
    ->name('practice.')
    ->group(__DIR__.'/practice.php');

require __DIR__.'/settings.php';
