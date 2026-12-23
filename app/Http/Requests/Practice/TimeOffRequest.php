<?php

namespace App\Http\Requests\Practice;

use Illuminate\Contracts\Validation\ValidationRule;

class TimeOffRequest extends PractitionerRequest
{
    /**
     * Get the validation rules that apply to the request. Times are those of the clock on Aruba.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // The limits catch a year that was typed wrong.
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:-1 year'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at', 'before:+2 years'],
            'everyone' => ['boolean'],
            'note' => ['nullable', 'string', 'max:100'],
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
            'date_format' => __('Fill in a day and a time.'),
            'starts_at.after' => __('Is the year right?'),
            'ends_at.after' => __('The end must be later than the start.'),
            'ends_at.before' => __('Is the year right?'),
        ];
    }
}
