<?php

namespace App\Http\Requests\Practice;

use App\Http\Requests\Booking\BookingRequest;
use App\Models\Scheduling\Service;
use App\Support\Languages;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * An appointment that staff make, often on the phone. Less is required than of someone who books on the site: staff
 * can ask, and a visit shouldn't wait for an email address.
 */
class AppointmentRequest extends AppointmentTimeRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'service_id' => ['required', 'uuid', Rule::exists(Service::class, 'id')],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', BookingRequest::PHONE],
            'email' => ['nullable', 'string', 'email:filter', 'max:200'],
            'locale' => ['required', Rule::in(Languages::codes())],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'after:1900-01-01', 'before:tomorrow'],
            'guardian_name' => ['nullable', 'string', 'max:100'],
            'guardian_phone' => ['nullable', 'string', BookingRequest::PHONE],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'phone.regex' => __('Fill in a phone number, like 560 1234 or +31 6 12345678.'),
            'guardian_phone.regex' => __('Fill in a phone number, like 560 1234 or +31 6 12345678.'),
            'date_of_birth' => __('Fill in a day in the past. Is the year right?'),
        ];
    }

    /**
     * Who comes and how to reach the booker, as an appointment keeps it.
     *
     * @return array<string, string|null>
     */
    public function person(): array
    {
        return $this->safe(['name', 'phone', 'email', 'locale', 'date_of_birth', 'guardian_name', 'guardian_phone']);
    }
}
