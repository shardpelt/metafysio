<?php

namespace App\Actions\Scheduling;

use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\OpeningHour;
use App\Models\Scheduling\TimeOff;
use App\Support\PracticeClock;
use Carbon\CarbonImmutable;

/**
 * The calendar as staff see it, day by day. Every "start" is in minutes since midnight on Aruba, so a page only has
 * to draw it. A cancelled appointment isn't in it: its time is free.
 */
class ReadCalendar
{
    /**
     * @param  CarbonImmutable  $first  midnight on Aruba
     * @return list<array{
     *     date: string, label: string, today: bool, weekend: bool,
     *     appointments: list<array{id: string, time: string, start: int, minutes: int, name: string, service: string, status: string}>,
     *     open: list<array{start: int, minutes: int}>,
     *     off: list<array{start: int, minutes: int, note: string|null}>,
     * }>
     */
    public function handle(CarbonImmutable $first, int $days): array
    {
        $end = $first->addDays($days);
        $week = OpeningHour::query()->listed()->get()->groupBy('weekday');
        $timeOff = TimeOff::query()->where('starts_at', '<', $end->utc())->where('ends_at', '>', $first->utc())->orderBy('starts_at')->get();
        $appointments = Appointment::query()->standing()->with('service')
            ->where('starts_at', '>=', $first->utc())->where('starts_at', '<', $end->utc())->orderBy('starts_at')->get()
            ->groupBy(fn (Appointment $appointment) => PracticeClock::local($appointment->starts_at)->toDateString());

        return array_map(function (int $number) use ($first, $week, $timeOff, $appointments) {
            $day = $first->addDays($number);
            $stretch = fn (CarbonImmutable $from, CarbonImmutable $until) => [
                'start' => (int) $day->diffInMinutes($from->max($day)),
                'minutes' => (int) $from->max($day)->diffInMinutes($until->min($day->addDay())),
            ];

            return [
                'date' => $day->toDateString(),
                'label' => $day->isoFormat('ddd D MMM'),
                'today' => $day->isSameDay(PracticeClock::now()),
                'weekend' => $day->isWeekend(),
                'appointments' => array_values($appointments->get($day->toDateString(), collect())->map(fn (Appointment $appointment) => [
                    'id' => $appointment->id,
                    'time' => PracticeClock::local($appointment->starts_at)->isoFormat('LT'),
                    ...$stretch($appointment->starts_at, $appointment->ends_at),
                    'name' => $appointment->name,
                    'service' => (string) $appointment->service->name,
                    'status' => $appointment->status->value,
                ])->all()),
                'open' => array_values($week->get($day->dayOfWeekIso, collect())->map(fn (OpeningHour $hours) => $stretch(
                    $day->setTimeFromTimeString($hours->opens_at),
                    $day->setTimeFromTimeString($hours->closes_at),
                ))->all()),
                'off' => array_values($timeOff->filter(fn (TimeOff $off) => $off->starts_at < $day->addDay() && $off->ends_at > $day)->map(fn (TimeOff $off) => [
                    ...$stretch($off->starts_at, $off->ends_at),
                    'note' => $off->note,
                ])->all()),
            ];
        }, range(0, $days - 1));
    }
}
