<?php

namespace App\Http\Middleware;

use App\Support\InternetLine;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * The two pages for a forgotten password are open to everyone, and Fortify has no limit for them. Each request keeps
 * the server busy for half a second, and many at once would tell in time who has a login. It goes around all pages of
 * Fortify (config/fortify.php), because Fortify takes no middleware for one of them.
 */
class GuardForgottenPassword
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('password.email', 'password.update')) {
            $key = $request->route()->getName().':'.hash('sha256', InternetLine::of($request));

            abort_unless(RateLimiter::attempt($key, 5, fn () => true), 429);

            // A list is an error when it is compared, and that is only done for an address with a login.
            $request->validate(['token' => ['string']]);
        }

        return $next($request);
    }
}
