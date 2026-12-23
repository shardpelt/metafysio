<?php

namespace App\Actions\Scheduling;

use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\ExtraHours;
use App\Models\Scheduling\TimeOff;
use App\Models\User;
use App\Support\PracticeClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * The calendar of a practitioner as staff see it, day by day. Every "start" is in minutes since midnight on Aruba, so a page only has
 * to draw it. A cancelled appointment isn't in it: its time is free.
 */
class ReadCalendar
{
    public function __construct(private readonly ReadOpenHours $readOpenHours) {}

    /**
     * @param  CarbonImmutable  $first  midnight on Aruba
     * @return list<array{
     *     date: string, label: string, today: bool, past: bool, weekend: bool,
     *     appointments: list<array{id: string, time: string, start: int, minutes: int, name: string, service: string, status: string}>,
     *     open: list<array{start: int, minutes: int}>,
     *     extra: list<array{id: string, start: int, minutes: int}>,
     *     off: list<array{id: string, start: int, minutes: int, from: string, until: string, everyone: bool, note: string|null}>,
     * }>
     */
    public function handle(User $practitioner, CarbonImmutable $first, int $days): array
    {
        $end = $first->addDays($days);
        $open = $this->readOpenHours->handle(new Collection([$practitioner]), $first, $days)[$practitioner->id];
        $timeOff = TimeOff::query()->of([$practitioner->id])->where('starts_at', '<', $end->utc())->where('ends_at', '>', $first->utc())->orderBy('starts_at')->get();
        $extra = $practitioner->extraHours()->whereBetween('date', [$first->toDateString(), $end->subDay()->toDateString()])->orderBy('opens_at')->get();
        $appointments = $practitioner->appointments()->standing()->with('service')
            ->where('starts_at', '>=', $first->utc())->where('starts_at', '<', $end->utc())->orderBy('starts_at')->get()
            ->groupBy(fn (Appointment $appointment) => PracticeClock::local($appointment->starts_at)->toDateString());

        return array_map(function (int $number) use ($first, $open, $extra, $timeOff, $appointments) {
            $day = $first->addDays($number);
            $stretch = fn (CarbonImmutable $from, CarbonImmutable $until) => [
                'start' => (int) $day->diffInMinutes($from->max($day)),
                'minutes' => (int) $from->max($day)->diffInMinutes($until->min($day->addDay())),
            ];

            return [
                'date' => $day->toDateString(),
                'label' => $day->isoFormat('ddd D MMM'),
                'today' => $day->isSameDay(PracticeClock::now()),
                'past' => $day < PracticeClock::now()->startOfDay(),
                'weekend' => $day->isWeekend(),
                'appointments' => array_values($appointments->get($day->toDateString(), collect())->map(fn (Appointment $appointment) => [
                    'id' => $appointment->id,
                    'time' => PracticeClock::local($appointment->starts_at)->isoFormat('LT'),
                    ...$stretch($appointment->starts_at, $appointment->ends_at),
                    'name' => $appointment->name,
                    'service' => (string) $appointment->service->name,
                    'status' => $appointment->status->value,
                ])->all()),
                'open' => array_map(fn (array $hours) => $stretch(...$hours), $open[$day->toDateString()]),
                'extra' => array_values($extra->filter(fn (ExtraHours $hours) => $hours->date->toDateString() === $day->toDateString())->map(fn (ExtraHours $hours) => [
                    'id' => $hours->id,
                    ...$stretch($day->setTimeFromTimeString($hours->opens_at), $day->setTimeFromTimeString($hours->closes_at)),
                ])->all()),
                'off' => array_values($timeOff->filter(fn (TimeOff $off) => $off->starts_at < $day->addDay() && $off->ends_at > $day)->map(fn (TimeOff $off) => [
                    'id' => $off->id,
                    ...$stretch($off->starts_at, $off->ends_at),
                    'from' => PracticeClock::local($off->starts_at)->isoFormat('ddd D MMM, LT'),
                    'until' => PracticeClock::local($off->ends_at)->isoFormat('ddd D MMM, LT'),
                    'everyone' => $off->practitioner_id === null,
                    'note' => $off->note,
                ])->all()),
            ];
        }, range(0, $days - 1));
    }
}
