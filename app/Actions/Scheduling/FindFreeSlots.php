<?php

namespace App\Actions\Scheduling;

use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\OpeningHour;
use App\Models\Scheduling\TimeOff;
use App\Support\PracticeClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * When a visit of this length can start. Worked out when someone looks, never stored: docs/design/booking.md, "Free times".
 */
class FindFreeSlots
{
    /**
     * @param  Appointment|null  $moving  the one that looks for another time, and isn't in its own way
     * @return array<string, non-empty-list<CarbonImmutable>> by day on Aruba ("2027-01-11"), only the days with room; the starts are in UTC
     */
    public function handle(int $minutes, ?Appointment $moving = null): array
    {
        $earliest = now()->addHours(config('practice.booking.notice_hours'));
        $today = PracticeClock::now()->startOfDay();
        $end = $today->addDays(config('practice.booking.days_ahead') + 1);

        $week = OpeningHour::query()->listed()->get()->groupBy('weekday');
        $taken = $this->taken($end, $moving);
        $slots = [];

        for ($day = $today; $day < $end; $day = $tomorrow) {
            $tomorrow = $day->addDay();
            $takenToday = $taken->filter(fn (array $stretch) => $stretch[0] < $tomorrow && $stretch[1] > $day)->all();

            foreach ($week->get($day->dayOfWeekIso, []) as $hours) {
                $closes = $day->setTimeFromTimeString($hours->closes_at);
                $start = $day->setTimeFromTimeString($hours->opens_at);

                while (($ends = $start->addMinutes($minutes)) <= $closes) {
                    if ($start >= $earliest && ! array_any($takenToday, fn (array $stretch) => $stretch[0] < $ends && $stretch[1] > $start)) {
                        $slots[$day->toDateString()][] = $start->utc();
                    }

                    $start = $start->addMinutes(config('practice.booking.step_minutes'));
                }
            }
        }

        return $slots;
    }

    /**
     * Time off, and the appointments that keep their time.
     *
     * @return Collection<int, array{CarbonImmutable, CarbonImmutable}> start and end
     */
    private function taken(CarbonImmutable $until, ?Appointment $moving): Collection
    {
        return collect([TimeOff::query(), Appointment::query()->standing()->whereKeyNot($moving?->id)])
            ->flatMap(fn ($query) => $query
                ->where('ends_at', '>', now())
                ->where('starts_at', '<', $until->utc())
                ->get(['starts_at', 'ends_at']))
            ->map(fn (TimeOff|Appointment $stretch) => [$stretch->starts_at, $stretch->ends_at]);
    }
}
