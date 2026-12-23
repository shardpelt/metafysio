<?php

use App\Actions\Scheduling\SendReminders;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RefuseBrokenText;
use App\Http\Middleware\SecurityHeaders;
use App\Support\ErrorNotice;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Around everything, so that the page during an update has them too.
        $middleware->prepend(SecurityHeaders::class);
        $middleware->append(RefuseBrokenText::class);

        // The live site has one name. A request with another one would get links to that name, also in the email to choose
        // a password.
        $middleware->trustHosts(subdomains: false);

        // A new password ends what is open on other devices.
        $middleware->authenticateSessions();

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->call(fn (SendReminders $reminders) => $reminders->handle())->name('reminders')->hourly()->withoutOverlapping();

        // At night on Aruba. What visitors of the demo typed is gone, and the example appointments are of this week again.
        $schedule->command('migrate:fresh --seed --force')->dailyAt('07:00')->environments('demo');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(fn (Throwable $e) => ErrorNotice::send($e));

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
