<?php

namespace App\Http\Requests\Practice;

use App\Models\Content\Text;
use App\Support\Languages;
use App\Support\TranslatedText;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TextRequest extends FormRequest
{
    /** The site makes links of a number: those need the country code, and break on a "(0)" after it. */
    private const array FORMATS = [
        'phone' => 'regex:/^\+[\d -]{7,}$/',
        'email' => 'email',
    ];

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return collect(Text::editable()[$this->route('group')])
            ->flatMap(fn (array $text, string $name) => isset($text['format'])
                ? [
                    $name => ['array:'.Languages::main()],
                    $name.'.'.Languages::main() => ['nullable', 'string', "max:{$text['max']}", self::FORMATS[$text['format']]],
                ]
                : TranslatedText::rules($name, max: $text['max']))
            ->all();
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['*.*.regex' => __('Start with + and the country code, like +297 560 1234.')];
    }
}
