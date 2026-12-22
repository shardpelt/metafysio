<?php

namespace App\Http\Requests\Practice;

use App\Support\TranslatedText;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ServiceRequest extends FormRequest
{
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
