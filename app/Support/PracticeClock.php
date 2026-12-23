<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * The clock on the wall of the practice. Times are stored in UTC; what people type and read is this clock.
 */
final class PracticeClock
{
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('practice.timezone'));
    }

    /** A stored time, to show or to compare with opening hours. */
    public static function local(CarbonImmutable $time): CarbonImmutable
    {
        return $time->setTimezone(config('practice.timezone'));
    }

    /** A stored time in words, in the language of the page: "Monday 11 January, 9:00 AM". */
    public static function words(CarbonImmutable $time): string
    {
        return self::local($time)->isoFormat('dddd D MMMM, LT');
    }

    /** What this clock says, "2026-12-24 09:00", to store. */
    public static function utc(string $local): CarbonImmutable
    {
        return CarbonImmutable::parse($local, config('practice.timezone'))->utc();
    }
}
