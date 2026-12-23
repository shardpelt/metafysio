<?php

namespace App\Http\Requests\Practice;

use Illuminate\Contracts\Validation\ValidationRule;

class ExtraHoursRequest extends PractitionerRequest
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
            'date' => ['required', 'date_format:Y-m-d'],
            'opens_at' => ['required', 'date_format:H:i'],
            'closes_at' => ['required', 'date_format:H:i', 'after:opens_at'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['closes_at.after' => __('The end must be later than the start.')];
    }
}
