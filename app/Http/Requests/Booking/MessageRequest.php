<?php

namespace App\Http\Requests\Booking;

use App\Support\PhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class MessageRequest extends VisitorRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'reply_to' => ['required', 'string', 'max:200', Rule::anyOf([['email:filter'], [PhoneNumber::RULE]])],
            // The page stops at 2000; a browser counts the end of a line once and sends it as two.
            'text' => ['required', 'string', 'max:4000'],
            // People don't see this field; robots fill it in.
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
            'name' => __('Fill in your name.'),
            'reply_to' => __('Fill in a phone number or an email address, like 560 1234 or name@example.com.'),
            'text' => __('Write your message, in at most 2000 characters.'),
            'website' => __('This did not work. Please try again, or call us.'),
        ];
    }

    protected function sender(): string
    {
        return $this->validated('reply_to');
    }
}
