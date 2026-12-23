<?php

use App\Http\Middleware\LockWhenLeftAlone;
use App\Http\Middleware\RequireSecondFactor;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route as Routes;
use Illuminate\Support\Str;

/** @return Collection<int, Route> */
function allRoutes(): Collection
{
    return collect(Routes::getRoutes()->getRoutes());
}

function hasLogin(Route $route): bool
{
    return array_intersect($route->gatherMiddleware(), ['auth', 'auth:web']) !== [];
}

test('only the site, booking and these routes are open to everyone', function () {
    $open = allRoutes()
        ->reject(hasLogin(...))
        ->map(fn (Route $route) => $route->getName() ?? $route->uri())
        ->reject(fn (string $name) => Str::startsWith($name, ['site.', 'booking.']))
        ->sort()->values()->all();

    // A route joins this list on purpose, never because a test failed.
    expect($open)->toBe([
        'home',
        'login',
        'login.store',
        'passkey.login',
        'passkey.login-options',
        'password.email',
        'password.request',
        'password.reset',
        'password.update',
        'robots',
        'sitemap',
        'two-factor.login',
        'two-factor.login.store',
        'up',
        'well-known.passkeys',
    ]);
});

test('the site only answers questions, because it has no session to protect a form with', function () {
    $site = allRoutes()->filter(fn (Route $route) => str_starts_with($route->getName() ?? '', 'site.'));

    expect($site->flatMap(fn (Route $route) => $route->methods())->unique()->values()->all())->toBe(['GET', 'HEAD']);
});

test('everything of the practice needs a login and a second factor', function () {
    $practice = allRoutes()->filter(fn (Route $route) => str_starts_with($route->uri(), 'practice'));

    expect($practice)->not->toBeEmpty();

    foreach ($practice as $route) {
        expect(hasLogin($route) && in_array(RequireSecondFactor::class, $route->gatherMiddleware()))->toBeTrue($route->uri());
    }
});

test('everything behind a login locks when the tablet is left alone', function () {
    $without = allRoutes()->filter(hasLogin(...))
        ->reject(fn (Route $route) => in_array(LockWhenLeftAlone::class, $route->gatherMiddleware()))
        ->map(fn (Route $route) => $route->uri());

    expect($without->values()->all())->toBe([]);
});

test('a second tap on a button of a visitor waits for the first', function () {
    $buttons = allRoutes()
        ->filter(fn (Route $route) => str_starts_with($route->getName() ?? '', 'booking.') && ! in_array('GET', $route->methods()))
        // Logging in or out twice is the same as once.
        ->reject(fn (Route $route) => in_array($route->getName(), ['booking.visits.login.store', 'booking.visits.logout']));

    expect($buttons->count())->toBeGreaterThan(5);

    foreach ($buttons as $route) {
        expect($route->locksFor())->not->toBeNull($route->getName());
    }
});
