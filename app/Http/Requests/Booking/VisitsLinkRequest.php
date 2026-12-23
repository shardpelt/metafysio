<?php

namespace App\Http\Requests\Booking;

use Illuminate\Contracts\Validation\ValidationRule;

class VisitsLinkRequest extends VisitorRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:filter', 'max:200'],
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
            'email' => __('Fill in an email address, like name@example.com.'),
            'website' => __('This did not work. Please try again, or call us.'),
        ];
    }

    protected function sender(): string
    {
        return $this->validated('email');
    }
}
