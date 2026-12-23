<?php

namespace App\Http\Requests\Practice;

use App\Concerns\ProfileValidationRules;
use App\Enums\StaffRole;
use App\Models\Scheduling\Service;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffRequest extends FormRequest
{
    use ProfileValidationRules {
        prepareForValidation as lowerEmail;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $staff = $this->route('staff');
        // So nobody locks themselves out, and there is always someone left who can open this page.
        $yourself = Rule::excludeIf($this->user()->is($staff));

        return [
            ...$this->profileRules($staff instanceof User ? $staff->id : null),
            'role' => [$yourself, 'required', Rule::enum(StaffRole::class)],
            'is_active' => [$yourself, 'boolean'],
            'services' => ['array'],
            'services.*' => ['uuid', Rule::exists(Service::class, 'id')],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->lowerEmail();
        // A browser sends nothing for a checkbox that is off.
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
