<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Number;

/**
 * The languages of the site, from config/practice.php.
 */
final class Languages
{
    /**
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_map(strval(...), array_keys(config('practice.locales')));
    }

    /**
     * The language every text must have, shown where a translation is missing.
     */
    public static function main(): string
    {
        return self::codes()[0];
    }

    /**
     * The language that an address names, "/nl/…", or else the one that the visitor's browser prefers.
     */
    public static function of(Request $request): string
    {
        $named = $request->segment(1);

        return in_array($named, self::codes(), true) ? $named : $request->getPreferredLanguage(self::codes()) ?? self::main();
    }

    /**
     * From here on texts, numbers and the links on a page are in this language.
     */
    public static function switchTo(string $code): void
    {
        app()->setLocale($code);
        Number::useLocale($code);
        URL::defaults(['locale' => $code]);
    }
}
