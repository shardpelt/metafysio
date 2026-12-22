<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps an account without two-factor login out of the practice. A passkey alone is not enough: the
 * password would still let someone in without a second factor.
 */
class RequireSecondFactor
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->hasEnabledTwoFactorAuthentication()) {
            return $next($request);
        }

        Inertia::flash('toast', ['type' => 'warning', 'message' => __('Turn on two-factor authentication to open the practice.')]);

        return to_route('security.edit');
    }
}
