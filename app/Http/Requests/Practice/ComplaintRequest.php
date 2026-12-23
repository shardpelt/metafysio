<?php

namespace App\Http\Requests\Practice;

use App\Enums\Dossier\Region;
use App\Models\Dossier\Complaint;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ComplaintRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'region' => ['required', Rule::enum(Region::class)],
            'name' => ['required', 'string', 'max:80', Rule::unique(Complaint::class)->where('region', $this->input('region'))->ignore($this->route('complaint'))],
            'is_hidden' => ['boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.unique' => __('This one is already in the list.')];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // A browser sends nothing for a checkbox that is off.
        $this->merge(['is_hidden' => $this->boolean('is_hidden')]);
    }
}
