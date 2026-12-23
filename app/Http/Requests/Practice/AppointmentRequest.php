<?php

namespace App\Http\Requests\Practice;

use App\Concerns\PersonValidationRules;
use App\Models\Dossier\Episode;
use App\Models\Patients\Patient;
use App\Models\Scheduling\Service;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * An appointment that staff make, often on the phone. Less is required than of someone who books on the site: staff
 * can ask, and a visit shouldn't wait for an email address.
 */
class AppointmentRequest extends AppointmentTimeRequest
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
            ...parent::rules(),
            'service_id' => ['required', 'uuid', Rule::exists(Service::class, 'id')],
            ...$this->personRules(required: 'phone'),
            // Of someone who was here before.
            'patient_id' => ['nullable', 'uuid', Rule::exists(Patient::class, 'id')],
            'episode_id' => ['nullable', 'uuid', Rule::exists(Episode::class, 'id')->where('patient_id', Str::isUuid($this->input('patient_id')) ? $this->input('patient_id') : null)],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [...parent::messages(), ...$this->personMessages()];
    }
}
