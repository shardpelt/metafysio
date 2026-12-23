<?php

namespace App\Http\Controllers\Booking;

use App\Actions\Scheduling\FindFreeSlots;
use App\Http\Controllers\Controller;
use App\Models\Scheduling\Service;
use App\Support\Languages;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/**
 * What to book, and when and with whom it can be.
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

        $practitioners = $service->practitioners()->treating()->get(['users.id', 'users.name']);
        $days = $find->handle($practitioners, $service->minutes);
        // Whoever has no free time is no choice.
        $free = $practitioners->only(array_unique(Arr::flatten($days)));
        $chosen = $free->find($request->integer('practitioner'));

        if ($chosen) {
            $theirs = fn (array $starts) => array_filter($starts, fn (array $who) => in_array($chosen->id, $who, true));
            $days = array_filter(array_map($theirs, $days));
        }

        return view('site.booking.times', [
            'service' => $service,
            'practitioners' => $free,
            'chosen' => $chosen,
            'days' => $days,
            'languages' => Arr::mapWithKeys(Languages::codes(), fn (string $locale) => [$locale => route('booking.services.show', [
                'locale' => $locale, 'service' => $service, 'practitioner' => $chosen,
            ])]),
        ]);
    }
}
