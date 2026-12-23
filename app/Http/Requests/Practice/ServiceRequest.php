<?php

namespace App\Http\Requests\Practice;

use App\Concerns\QuestionValidationRules;
use App\Models\Intake\Questionnaire;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\TranslatedText;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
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
            ...TranslatedText::rules('name', max: 80, required: true),
            ...TranslatedText::rules('description', max: 500),
            'minutes' => ['required', 'integer', 'between:5,240'],
            'price' => ['nullable', 'decimal:0,2', 'between:0,99999'],
            'is_published' => ['boolean'],
            ...$this->questionRules(most: Service::MOST_QUESTIONS),
            'questionnaire_id' => ['nullable', 'uuid', Rule::exists(Questionnaire::class, 'id')],
            'practitioners' => ['required', 'array'],
            'practitioners.*' => [Rule::in(User::query()->treating()->pluck('id'))],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['practitioners.required' => __('Choose who does this. Nobody can book it otherwise.')];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // A browser sends nothing for a checkbox that is off, or for a list without anything in it.
        $this->merge(['is_published' => $this->boolean('is_published'), 'questions' => $this->input('questions', [])]);
    }
}
