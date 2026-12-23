<?php

namespace App\Http\Controllers\Booking;

use App\Actions\Scheduling\FindFreeSlots;
use App\Http\Controllers\Controller;
use App\Models\Scheduling\Service;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * What to book, and when it can be.
 */
class ServiceController extends Controller
{
    public function index(): View
    {
        return view('site.booking.services', [
            'services' => Service::query()->published()->listed()->get(),
        ]);
    }

    public function show(Request $request, Service $service, FindFreeSlots $find): View
    {
        abort_unless($service->is_published, 404);

        // Someone whose time was just taken filled in the form already: keep it for the time they choose now.
        $request->session()->keep(['_old_input']);

        return view('site.booking.times', ['service' => $service, 'days' => $find->handle($service->minutes)]);
    }
}
