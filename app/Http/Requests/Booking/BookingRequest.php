<?php

namespace App\Http\Requests\Booking;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class BookingRequest extends FormRequest
{
    private const string PHONE = 'regex:/^[\d +().-]{7,30}$/';

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'start' => ['required', 'date_format:Y-m-d\TH:i'],
            'name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['date_format:Y-m-d', 'after:1900-01-01', 'before:tomorrow'],
            'phone' => ['required', 'string', self::PHONE],
            'email' => ['required', 'string', 'email:filter', 'max:200'],
            // The law wants a parent or guardian to agree (docs/privacy-and-law.md). With an adult we don't keep one.
            ...$this->isForMinor() ? [
                'guardian_name' => ['required', 'string', 'max:100'],
                'guardian_phone' => ['required', 'string', self::PHONE],
                'guardian_agrees' => ['accepted'],
            ] : [],
            // People don't see this field; robots fill it in. A browser might too, so the refusal says so.
            'website' => ['prohibited'],
        ];
    }

    /**
     * Get custom messages for validator errors: one per field, whatever is wrong with it.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start' => __('Choose a time first.'),
            'name' => __('Fill in the name of who comes.'),
            'date_of_birth' => __('Fill in the day, the month and the whole year, like 14 5 1990.'),
            'phone' => __('Fill in a phone number, like 560 1234 or +31 6 12345678.'),
            'email' => __('Fill in an email address, like name@example.com.'),
            'guardian_name' => __('Someone under 18 needs a parent or guardian. Fill in their name.'),
            'guardian_phone' => __('Fill in the phone number of the parent or guardian.'),
            'guardian_agrees' => __('Someone under 18 can come when a parent or guardian agrees.'),
            'website' => __('This did not work. Please try again, or call us.'),
        ];
    }

    /**
     * Who comes and how to reach the booker, as an appointment keeps it.
     *
     * @return array<string, string>
     */
    public function person(): array
    {
        return $this->safe(['name', 'date_of_birth', 'phone', 'email', 'guardian_name', 'guardian_phone']);
    }

    /**
     * Nobody can fill the calendar, or someone's inbox. Not Laravel's middleware: its headers tell how often an
     * email address was used, and so whether someone else booked.
     */
    public function isOverLimit(): bool
    {
        return array_any($this->limits(), fn (int $most, string $key) => RateLimiter::tooManyAttempts($key, $most));
    }

    /** Only for an appointment that was made; a mistake in the form costs nothing. */
    public function countForLimit(): void
    {
        foreach (array_keys($this->limits()) as $key) {
            RateLimiter::hit($key, decaySeconds: 3600);
        }
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['date_of_birth' => $this->birthday()]);
    }

    /**
     * @return array<string, int> appointments an hour, per email address and per internet address
     */
    private function limits(): array
    {
        return [
            'booking:'.hash('sha256', Str::lower($this->validated('email'))) => 5,
            // Not lower, because many phones on a mobile network share one.
            'booking:'.hash('sha256', (string) $this->ip()) => 30,
        ];
    }

    /**
     * Under 18 on the day of the visit. Dates written as year, month, day can be compared as text.
     */
    private function isForMinor(): bool
    {
        return $this->birthday(yearsLater: 18) > $this->input('start');
    }

    /** The day of birth is three fields, because leafing back forty years in a phone's calendar takes too long. */
    private function birthday(int $yearsLater = 0): string
    {
        return sprintf('%04d-%02d-%02d', $this->integer('birth_year') + $yearsLater, $this->integer('birth_month'), $this->integer('birth_day'));
    }
}
