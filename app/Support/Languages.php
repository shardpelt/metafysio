<?php

namespace App\Support;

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
}
