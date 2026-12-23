<?php

namespace App\Http\Requests\Practice;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * For a page about one practitioner.
 */
class PractitionerRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['practitioner' => [Rule::in(User::query()->treating()->pluck('id'))]];
    }

    /** The one who was chosen, or else whoever looks. */
    public function practitioner(): User
    {
        return User::query()->treating()->whereKey($this->validated('practitioner', $this->user()->id))->firstOrFail();
    }
}
