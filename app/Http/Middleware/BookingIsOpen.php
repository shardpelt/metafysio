<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Booking takes personal data, so it opens later than the site: when everything in the gate of
 * docs/ROADMAP.md is there. Until then its pages don't exist, and the Book button opens WhatsApp.
 */
class BookingIsOpen
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('practice.booking.open'), 404);

        return $next($request);
    }
}
