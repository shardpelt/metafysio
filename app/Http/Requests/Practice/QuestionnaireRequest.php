<?php

namespace App\Http\Requests\Practice;

use App\Concerns\QuestionValidationRules;
use App\Models\Intake\Questionnaire;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class QuestionnaireRequest extends FormRequest
{
    use QuestionValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            ...$this->questionRules(most: Questionnaire::MOST_QUESTIONS),
            'questions' => ['required', 'array', 'list', 'max:'.Questionnaire::MOST_QUESTIONS],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['questions.required' => __('Add at least one question.')];
    }
}
