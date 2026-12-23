<?php

namespace App\Concerns;

use App\Support\Languages;
use App\Support\PhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Who someone is and how to reach them, as staff fill it in: of a patient, and of whoever comes to an appointment.
 */
trait PersonValidationRules
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function personRules(string $required): array
    {
        $presence = fn (string $field) => $field === $required ? 'required' : 'nullable';

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => [$presence('phone'), 'string', PhoneNumber::RULE],
            'email' => ['nullable', 'string', 'email:filter', 'max:200'],
            'locale' => ['required', Rule::in(Languages::codes())],
            'date_of_birth' => [$presence('date_of_birth'), 'date_format:Y-m-d', 'after:1900-01-01', 'before:tomorrow'],
            'guardian_name' => ['nullable', 'string', 'max:100'],
            'guardian_phone' => ['nullable', 'string', PhoneNumber::RULE],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function personMessages(): array
    {
        return [
            'phone.regex' => __('Fill in a phone number, like 560 1234 or +31 6 12345678.'),
            'guardian_phone.regex' => __('Fill in a phone number, like 560 1234 or +31 6 12345678.'),
            'date_of_birth' => __('Fill in a day in the past. Is the year right?'),
        ];
    }

    /**
     * @return array<string, string|null>
     */
    public function person(): array
    {
        return $this->safe(['name', 'phone', 'email', 'locale', 'date_of_birth', 'guardian_name', 'guardian_phone']);
    }
}
