<?php

namespace App\Http\Requests\Practice;

use App\Concerns\PersonValidationRules;
use App\Models\Scheduling\Appointment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PatientRequest extends FormRequest
{
    use PersonValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->personRules(required: 'date_of_birth'),
            // The one they came for, when that is why they are added.
            'appointment' => ['nullable', 'uuid', Rule::exists(Appointment::class, 'id')],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->personMessages();
    }

    public function appointment(): ?Appointment
    {
        return Appointment::query()->whereKey($this->validated('appointment'))->first();
    }
}
