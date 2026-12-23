<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Support\Languages;
use App\Support\VisitorLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/**
 * The link in the email. Opening it does nothing yet: programs that check emails open every link in them.
 */
class VisitorLoginController extends Controller
{
    public function create(string $code): View|RedirectResponse
    {
        if (VisitorLogin::email($code) === null) {
            return to_route('booking.visits.index')->with('expired', true);
        }

        return view('site.booking.visits-login', [
            'languages' => Arr::mapWithKeys(Languages::codes(), fn (string $locale) => [$locale => route('booking.visits.login', ['locale' => $locale, 'code' => $code])]),
        ]);
    }

    public function store(Request $request, string $code): RedirectResponse
    {
        $email = VisitorLogin::email($code);

        if ($email === null) {
            return to_route('booking.visits.index')->with('expired', true);
        }

        $request->session()->regenerate();
        $request->session()->put(VisitorLogin::SESSION, $email);

        return to_route('booking.visits.index');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget(VisitorLogin::SESSION);

        return to_route('booking.visits.index');
    }
}
