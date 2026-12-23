<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Tells the owner by email that something went wrong, and where. Not the error's message: that can quote what
 * someone typed, and an email passes other companies. The rest is in the log on the server.
 */
final class ErrorNotice
{
    public static function send(Throwable $e): void
    {
        $to = config('practice.errors_to');

        if (! $to) {
            return;
        }

        $place = Str::after($e->getFile(), base_path().'/').":{$e->getLine()}";
        // The name of the page and not its address: a link of a booker is all someone needs to open the appointment.
        $page = request()->route()?->getName() ?? 'none, so a queued or scheduled job, or a command';

        try {
            // Not queued: the queue may be what is broken. One an hour for the same place, however often it happens.
            RateLimiter::attempt("error:{$place}", 1, fn () => Mail::raw(
                implode("\n", [$e::class, $place, "Page: {$page}", 'At: '.now()->toDateTimeString().' UTC', '', 'More is in the log on the server.']),
                fn ($mail) => $mail->to($to)->subject(config('app.name').': something went wrong'),
            ), 3600);
        } catch (Throwable $failure) {
            Log::error('The email about an error was not sent: '.$failure::class);
        }
    }
}
