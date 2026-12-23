<?php

namespace App\Http\Requests\Booking;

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
    public const string PHONE = 'regex:/^[\d +().-]{7,30}$/';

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

    /**
     * @return array<string, int> how many an hour of this form, per sender and per internet address
     */
    private function limits(): array
    {
        return [
            static::class.':'.hash('sha256', Str::lower($this->sender())) => 5,
            // Not lower, because many phones on a mobile network share one.
            static::class.':'.hash('sha256', (string) $this->ip()) => 30,
        ];
    }
}
