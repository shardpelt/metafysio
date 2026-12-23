<?php

namespace App\Http\Requests\Practice;

use App\Exceptions\TimeTaken;
use App\Support\PracticeClock;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class AppointmentTimeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. The time is that of the clock on Aruba.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // The limits catch a year that was typed wrong.
            'date' => ['required', 'date_format:Y-m-d', 'after:-1 year', 'before:+2 years'],
            'time' => ['required', 'date_format:H:i'],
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
            'date' => __('Fill in a day. Is the year right?'),
            'time' => __('Fill in a time.'),
        ];
    }

    public function startsAt(): CarbonImmutable
    {
        return PracticeClock::utc("{$this->validated('date')} {$this->validated('time')}");
    }

    /**
     * Do this, or say at the time that another appointment is in the way.
     *
     * @template T
     *
     * @param  Closure(): T  $save
     * @return T
     */
    public function orTaken(Closure $save): mixed
    {
        try {
            return $save();
        } catch (TimeTaken) {
            throw ValidationException::withMessages(['time' => __('Another appointment is in the way. Choose another time.')]);
        }
    }
}
