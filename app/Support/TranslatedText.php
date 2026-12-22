<?php

namespace App\Support;

use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use Stringable;

/**
 * A text the practice writes in every language of the site, kept in one jsonb column.
 *
 * Printed, it is the text in the visitor's language, or in the main language where that translation is
 * missing. As an array it holds every language, for the form that edits it.
 *
 * @implements Arrayable<string, string>
 */
final readonly class TranslatedText implements Arrayable, Castable, Stringable
{
    /** @var array<string, string> language code => text, only the languages that have one */
    private array $texts;

    /**
     * @param  array<string, string|null>  $texts
     */
    public function __construct(array $texts)
    {
        $this->texts = array_filter($texts, filled(...));
    }

    public function __toString(): string
    {
        return $this->texts[app()->getLocale()] ?? $this->texts[Languages::main()] ?? '';
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return $this->texts;
    }

    /**
     * Validation rules for one such field. Only the main language can be required: a missing
     * translation never stops the practice from saving.
     *
     * @return array<string, list<string>>
     */
    public static function rules(string $field, int $max, bool $required = false): array
    {
        $rules = [$field => ['array:'.implode(',', Languages::codes())]];

        foreach (Languages::codes() as $locale) {
            $presence = $required && $locale === Languages::main() ? 'required' : 'nullable';
            $rules["{$field}.{$locale}"] = [$presence, 'string', "max:{$max}"];
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return CastsAttributes<self, self|array<string, string|null>>
     */
    public static function castUsing(array $arguments): CastsAttributes
    {
        return new class implements CastsAttributes
        {
            public function get(Model $model, string $key, mixed $value, array $attributes): TranslatedText
            {
                return new TranslatedText(json_decode($value ?? '{}', true));
            }

            public function set(Model $model, string $key, mixed $value, array $attributes): string
            {
                $text = $value instanceof TranslatedText ? $value : new TranslatedText($value);

                return json_encode((object) $text->toArray(), JSON_THROW_ON_ERROR);
            }
        };
    }
}
