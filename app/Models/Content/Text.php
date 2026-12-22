<?php

namespace App\Models\Content;

use App\Support\Languages;
use App\Support\TranslatedText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * What the practice made of a text of the site. config/texts.php lists the texts and has our own version of
 * each; a row exists only for what the practice changed.
 *
 * @property string $key "group.name" in config/texts.php
 * @property TranslatedText $value only the languages that the practice changed
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table(key: 'key', keyType: 'string', incrementing: false)]
#[Fillable(['key', 'value'])]
class Text extends Model
{
    /**
     * Every text as visitors see it now: the practice's version, and ours where it has none.
     *
     * @return array<string, TranslatedText> by key
     */
    public static function current(): array
    {
        $own = self::query()->get()->keyBy('key');
        $current = [];

        foreach (self::editable() as $group => $texts) {
            foreach (array_keys($texts) as $name) {
                $key = "{$group}.{$name}";
                $current[$key] = new TranslatedText([
                    ...self::ours($key)->toArray(),
                    ...$own->get($key)?->value->toArray() ?? [],
                ]);
            }
        }

        return $current;
    }

    /**
     * The texts that exist, from config/texts.php.
     *
     * @return array<string, array<string, array{label: string, max: int, default: string, multiline?: bool, format?: string}>> group => name => text
     */
    public static function editable(): array
    {
        return config('texts');
    }

    /**
     * Our own version, in every language of the site.
     */
    public static function ours(string $key): TranslatedText
    {
        $english = config("texts.{$key}.default");

        return new TranslatedText(collect(Languages::codes())
            ->mapWithKeys(fn (string $locale) => [$locale => __($english, locale: $locale)])
            ->all());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['value' => TranslatedText::class];
    }
}
