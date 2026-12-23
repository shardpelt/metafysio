<?php

namespace App\Http\Requests\Booking;

use App\Concerns\AnswersQuestions;
use App\Models\Scheduling\Appointment;
use App\Support\Question;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;

/**
 * Not a VisitorRequest: only who has the link of an appointment can send it, and only once.
 */
class IntakeRequest extends FormRequest
{
    use AnswersQuestions;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->answerRules();
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['answers.*' => __('Answer this question.')];
    }

    /**
     * @return Collection<int, Question>
     */
    protected function questions(): Collection
    {
        $appointment = $this->route('appointment');

        return $appointment instanceof Appointment ? $appointment->service->questionnaire->questions ?? new Collection : new Collection;
    }
}
