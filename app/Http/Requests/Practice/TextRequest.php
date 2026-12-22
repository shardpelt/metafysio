<?php

namespace App\Http\Requests\Practice;

use App\Models\Content\Text;
use App\Support\TranslatedText;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TextRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return collect(Text::editable()[$this->route('group')])
            ->flatMap(fn (array $text, string $name) => TranslatedText::rules($name, max: $text['max']))
            ->all();
    }
}
