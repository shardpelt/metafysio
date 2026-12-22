<?php

namespace App\Http\Requests\Practice;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class OpeningHoursRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // A browser sends nothing for a week without hours.
            'hours' => ['array', 'max:50'],
            'hours.*.weekday' => ['required', 'integer', 'between:1,7'],
            'hours.*.opens_at' => ['required', 'date_format:H:i'],
            'hours.*.closes_at' => ['required', 'date_format:H:i', 'after:hours.*.opens_at'],
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $before = null;

            foreach ($this->collect('hours')->sortBy(['weekday', 'opens_at']) as $i => $hours) {
                if ($before && $before['weekday'] == $hours['weekday'] && $before['closes_at'] > $hours['opens_at']) {
                    $validator->errors()->add("hours.{$i}.opens_at", __('This overlaps other hours on the same day.'));
                }

                $before = $hours;
            }
        }];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['hours.*.closes_at.after' => __('The end must be later than the start.')];
    }
}
