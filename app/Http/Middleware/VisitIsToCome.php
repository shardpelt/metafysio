<?php

namespace App\Http\Middleware;

use App\Models\Scheduling\Appointment;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The link of an appointment stops when the visit starts. The signature only knows when that was as the link was
 * made, and the visit may have moved to an earlier day since.
 */
class VisitIsToCome
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $appointment = $request->route('appointment');

        abort_if($appointment instanceof Appointment && $appointment->starts_at->isPast(), 403);

        return $next($request);
    }
}
