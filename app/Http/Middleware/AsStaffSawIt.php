<?php

namespace App\Http\Middleware;

use App\Models\Scheduling\Appointment;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff change an appointment only as their page showed it. When the booker or a colleague changed it in the
 * meantime, they see how it is now, and nothing is undone without anyone knowing.
 */
class AsStaffSawIt
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $appointment = $request->route('appointment');

        if ($appointment instanceof Appointment && $request->integer('seen') !== $appointment->version()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('This appointment was changed in the meantime, so nothing was saved. Here you see how it is now.')]);

            return to_route('practice.appointments.show', $appointment);
        }

        return $next($request);
    }
}
