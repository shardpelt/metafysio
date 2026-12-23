<?php

namespace App\Http\Requests\Booking;

use App\Support\InternetLine;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * A form that anyone can send. Nobody can fill the calendar with it, or someone's inbox. Not Laravel's middleware:
 * its headers tell how often an email address was used, and so whether someone else booked.
 */
abstract class VisitorRequest extends FormRequest
{
    /** An hour, of one form. */
    public const int MOST_PER_SENDER = 5;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    abstract public function rules(): array;

    /** The email address or phone number that the visitor filled in. */
    abstract protected function sender(): string;

    public function isOverLimit(): bool
    {
        return array_any($this->limits(), fn (int $most, string $key) => RateLimiter::tooManyAttempts($key, $most));
    }

    /** Only for a form that was accepted; a mistake in it costs nothing. */
    public function countForLimit(): void
    {
        foreach (array_keys($this->limits()) as $key) {
            RateLimiter::hit($key, decaySeconds: 3600);
        }
    }

    /** What is counted for one email address or phone number. */
    public static function senderKey(string $sender): string
    {
        return static::class.':'.hash('sha256', Str::lower($sender));
    }

    /**
     * @return array<string, int> how many an hour of this form, per sender and per internet line
     */
    private function limits(): array
    {
        return [
            static::senderKey($this->sender()) => self::MOST_PER_SENDER,
            // Not lower, because many phones on a mobile network share one.
            static::class.':'.hash('sha256', InternetLine::of($this)) => 30,
        ];
    }
}
