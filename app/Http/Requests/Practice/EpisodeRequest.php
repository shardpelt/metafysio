<?php

namespace App\Http\Requests\Practice;

use App\Enums\Dossier\Side;
use App\Models\Dossier\Complaint;
use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class EpisodeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $patient = $this->route('patient');

        return [
            'complaint_id' => ['required', 'uuid', Rule::exists(Complaint::class, 'id')],
            'side' => ['nullable', Rule::enum(Side::class)],
            'opened_on' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before:2100-01-01'],
            'closed_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:opened_on', 'before:2100-01-01'],
            'diagnosis' => ['nullable', 'string', 'max:2000'],
            'referral' => ['nullable', 'string', 'max:500'],
            'approved_visits' => ['nullable', 'integer', 'between:1,999'],
            // The visit it was opened at. Only when it is a new one.
            ...$patient instanceof Patient ? ['appointment' => ['nullable', 'uuid', Rule::exists(Appointment::class, 'id')->where('patient_id', $patient->id)]] : [],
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
            'complaint_id' => __('Choose a complaint from the list.'),
            'closed_on.after_or_equal' => __('It can’t end before it began.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return Arr::except($this->validated(), 'appointment');
    }

    public function appointment(): ?Appointment
    {
        return Appointment::query()->whereKey($this->validated('appointment'))->first();
    }
}
