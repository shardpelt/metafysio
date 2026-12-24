<?php

namespace App\Actions\Scheduling;

use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\TimeOff;
use App\Models\User;
use App\Support\PracticeClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * When a visit of this length can start, and with whom. Worked out when someone looks, never stored:
 * docs/design/booking.md, "Free times".
 */
class FindFreeSlots
{
    public function __construct(private readonly ReadOpenHours $readOpenHours) {}

    /**
     * @param  Collection<int, User>  $practitioners  who could do it
     * @param  Appointment|null  $moving  the one that looks for another time: it isn't in its own way, and gets no day that needs a guardian who never agreed
     * @return array<string, non-empty-array<string, non-empty-list<int>>> by day ("2027-01-11") and start ("2027-01-11T08:00") on Aruba: the ids of who is free; only the days with room
     */
    public function handle(Collection $practitioners, int $minutes, ?Appointment $moving = null): array
    {
        $earliest = now()->addHours(config('practice.booking.notice_hours'));
        $today = PracticeClock::now()->startOfDay();
        $days = config('practice.booking.days_ahead') + 1;

        $taken = $this->taken($practitioners, $today->addDays($days), $moving);
        $slots = [];

        foreach ($this->readOpenHours->handle($practitioners, $today, $days) as $id => $open) {
            foreach ($open as $day => $stretches) {
                if ($moving?->lacksGuardianOn($day)) {
                    continue;
                }

                foreach ($stretches as [$start, $closes]) {
                    // First only what is on this stretch: there are many starts, and more appointments.
                    $inTheWay = array_filter($taken[$id], fn (array $other) => $other[0] < $closes && $other[1] > $start);

                    while (($ends = $start->addMinutes($minutes)) <= $closes) {
                        if ($start >= $earliest && ! array_any($inTheWay, fn (array $other) => $other[0] < $ends && $other[1] > $start)) {
                            $slots[$day][$start->format('Y-m-d\TH:i')][] = $id;
                        }

                        $start = $start->addMinutes(config('practice.booking.step_minutes'));
                    }
                }
            }
        }

        ksort($slots);

        return array_map(function (array $starts) {
            ksort($starts);

            return $starts;
        }, $slots);
    }

    /**
     * Time off, and the appointments that keep their time.
     *
     * @param  Collection<int, User>  $practitioners
     * @return array<int, list<array{CarbonImmutable, CarbonImmutable}>> start and end, by the id of the practitioner
     */
    private function taken(Collection $practitioners, CarbonImmutable $until, ?Appointment $moving): array
    {
        $ids = $practitioners->modelKeys();
        $stretches = collect([
            TimeOff::query()->of($ids),
            Appointment::query()->standing()->whereIn('practitioner_id', $ids)->whereKeyNot($moving?->id),
        ])->flatMap(fn ($query) => $query
            ->where('ends_at', '>', now())
            ->where('starts_at', '<', $until->utc())
            ->get(['practitioner_id', 'starts_at', 'ends_at']));

        return collect($ids)->mapWithKeys(fn (int $id) => [$id => array_values($stretches
            ->filter(fn (TimeOff|Appointment $stretch) => in_array($stretch->practitioner_id, [$id, null], true))
            ->map(fn (TimeOff|Appointment $stretch) => [$stretch->starts_at, $stretch->ends_at])
            ->all())])->all();
    }
}
