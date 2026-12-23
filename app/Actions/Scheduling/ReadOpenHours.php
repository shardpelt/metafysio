<?php

namespace App\Actions\Scheduling;

use App\Models\Scheduling\ExtraHours;
use App\Models\Scheduling\OpeningHour;
use App\Models\User;
use App\Support\Stretches;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * When each practitioner is there, day by day: the opening hours and the extra ones. Time off isn't taken out of it.
 */
class ReadOpenHours
{
    /**
     * @param  Collection<int, User>  $practitioners
     * @param  CarbonImmutable  $first  midnight on Aruba
     * @return array<int, array<string, list<array{CarbonImmutable, CarbonImmutable}>>> by the id of the practitioner, and by day ("2027-01-11"); hours that touch are one stretch
     */
    public function handle(Collection $practitioners, CarbonImmutable $first, int $days): array
    {
        $week = OpeningHour::query()->whereIn('practitioner_id', $practitioners->modelKeys())->get()->groupBy(['practitioner_id', 'weekday']);
        $extra = ExtraHours::query()->whereIn('practitioner_id', $practitioners->modelKeys())
            ->whereBetween('date', [$first->toDateString(), $first->addDays($days - 1)->toDateString()])
            ->get()->groupBy(fn (ExtraHours $hours) => "{$hours->practitioner_id} {$hours->date->toDateString()}");
        $open = [];

        foreach ($practitioners as $practitioner) {
            for ($day = $first; $day < $first->addDays($days); $day = $day->addDay()) {
                $open[$practitioner->id][$day->toDateString()] = Stretches::merge(
                    array_map(fn (OpeningHour|ExtraHours $hours) => [
                        $day->setTimeFromTimeString($hours->opens_at),
                        $day->setTimeFromTimeString($hours->closes_at),
                    ], [
                        ...$week->get($practitioner->id)?->get($day->dayOfWeekIso) ?? [],
                        ...$extra->get("{$practitioner->id} {$day->toDateString()}") ?? [],
                    ]),
                );
            }
        }

        return $open;
    }
}
