<?php

namespace App\Models\Scheduling;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * One stretch of the week in which the practice can be booked. Two on a day have a break between them.
 *
 * @property string $id
 * @property int $weekday 1 is Monday, 7 is Sunday
 * @property string $opens_at what the clock on Aruba says, "08:00"
 * @property string $closes_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['weekday', 'opens_at', 'closes_at'])]
class OpeningHour extends Model
{
    use HasUuids;

    /**
     * The week as visitors read it, in their language, days with the same hours together:
     * "Monday – Friday: 8:00 AM–12:00 PM, 1:00 PM–5:00 PM".
     */
    public static function week(): string
    {
        // 1 January 2024 is a Monday, so the first dates of that month are the numbers of the weekdays.
        $day = fn (int $weekday) => CarbonImmutable::create(2024, 1, $weekday)->isoFormat('dddd');
        $time = fn (string $time) => CarbonImmutable::parse($time)->isoFormat('LT');
        // Hard spaces and a joiner after the dash: on a phone "8:00 AM–12:00 PM" stays on one line.
        $range = fn (OpeningHour $hour) => str_replace([' ', '–'], ["\u{A0}", "–\u{2060}"], "{$time($hour->opens_at)}–{$time($hour->closes_at)}");
        $stretches = [];

        foreach (self::query()->listed()->get()->groupBy('weekday') as $weekday => $hours) {
            $text = $hours->map($range)->join(', ');
            $before = array_key_last($stretches);

            if ($before !== null && $stretches[$before]['until'] === $weekday - 1 && $stretches[$before]['text'] === $text) {
                $stretches[$before]['until'] = $weekday;
            } else {
                $stretches[] = ['from' => $weekday, 'until' => $weekday, 'text' => $text];
            }
        }

        return collect($stretches)
            ->map(fn (array $days) => Str::ucfirst(implode(' – ', array_map($day, array_unique([$days['from'], $days['until']])))).": {$days['text']}")
            ->join("\n");
    }

    /**
     * The order of the week.
     *
     * @param  Builder<OpeningHour>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->orderBy('weekday')->orderBy('opens_at');
    }

    /**
     * @return Attribute<string, string>
     */
    protected function opensAt(): Attribute
    {
        return Attribute::get(fn (string $time) => substr($time, 0, 5));
    }

    /**
     * @return Attribute<string, string>
     */
    protected function closesAt(): Attribute
    {
        return Attribute::get(fn (string $time) => substr($time, 0, 5));
    }
}
