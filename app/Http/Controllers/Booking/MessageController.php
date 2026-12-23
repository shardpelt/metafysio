<?php

namespace App\Http\Controllers\Booking;

use App\Actions\Contact\ReceiveMessage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\MessageRequest;
use App\Support\Languages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/**
 * The contact form.
 */
class MessageController extends Controller
{
    public function create(): View
    {
        return view('site.booking.message', [
            'languages' => Arr::mapWithKeys(Languages::codes(), fn (string $locale) => [$locale => route('booking.messages.create', $locale)]),
        ]);
    }

    public function store(MessageRequest $request, ReceiveMessage $receive): RedirectResponse
    {
        $message = $request->safe(['name', 'reply_to', 'text']);
        $print = hash('sha256', serialize($message));

        // The button was tapped twice: the same message is kept once.
        if ($request->session()->get('message') !== $print) {
            if ($request->isOverLimit()) {
                return to_route('booking.messages.create')->withInput()->with('limited', true);
            }

            $receive->handle($message);
            $request->countForLimit();
            $request->session()->put('message', $print);
        }

        return to_route('booking.messages.create')->with('sent', true);
    }
}
