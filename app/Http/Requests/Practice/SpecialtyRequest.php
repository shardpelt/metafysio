<?php

namespace App\Http\Requests\Practice;

use App\Models\Scheduling\Service;
use App\Support\TranslatedText;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SpecialtyRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...TranslatedText::rules('name', max: 60, required: true),
            ...TranslatedText::rules('summary', max: 160, required: true),
            ...TranslatedText::rules('body', max: 3000),
            'service_id' => ['nullable', 'uuid', Rule::exists(Service::class, 'id')],
            'position' => ['required', 'integer', 'between:1,99'],
            'is_published' => ['boolean'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // A browser sends nothing for a checkbox that is off.
        $this->merge(['is_published' => $this->boolean('is_published')]);
    }
}
