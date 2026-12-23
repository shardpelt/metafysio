<?php

use App\Http\Controllers\Site\SitemapController;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\KeepCampaign;
use App\Http\Middleware\LockWhenLeftAlone;
use App\Http\Middleware\RequireSecondFactor;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ShareTexts;
use App\Support\Languages;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// One file per surface: who is looking decides what the page may reach (docs/ARCHITECTURE.md).

// Reading the site needs no session, so it leaves no cookie. A form does need one: its route goes elsewhere.
Route::withoutMiddleware([
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
    HandleInertiaRequests::class,
])->group(function () {
    Route::get('/', fn (Request $request) => to_route('site.home', ['locale' => Languages::of($request)]))->middleware(KeepCampaign::class)->name('home');

    // Here and not as a file, because it names the address of the site.
    Route::get('robots.txt', fn () => response("User-agent: *\nDisallow:\n\nSitemap: ".route('sitemap')."\n")->header('Content-Type', 'text/plain'))->name('robots');
    Route::get('sitemap.xml', SitemapController::class)->name('sitemap');

    Route::prefix('{locale}')
        ->whereIn('locale', Languages::codes())
        ->middleware([SetLocale::class, ShareTexts::class, KeepCampaign::class])
        ->name('site.')
        ->group(__DIR__.'/site.php');
});

Route::prefix('{locale}')
    ->whereIn('locale', Languages::codes())
    ->middleware([SetLocale::class, ShareTexts::class, KeepCampaign::class])
    ->name('booking.')
    ->group(__DIR__.'/booking.php');

Route::prefix('practice')
    ->middleware(['auth', LockWhenLeftAlone::class, RequireSecondFactor::class])
    ->name('practice.')
    ->group(__DIR__.'/practice.php');

// Someone types a long note: nothing reaches the server, so the page says now and then that they are still there.
Route::post('still-here', fn () => response()->noContent())->middleware(['auth', LockWhenLeftAlone::class])->name('still-here');

require __DIR__.'/settings.php';
