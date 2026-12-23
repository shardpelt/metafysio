<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Scheduling\ReadCalendar;
use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\PractitionerRequest;
use App\Models\User;
use App\Support\PracticeClock;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A day, a week or a month of one practitioner. The month is for planning: it shows how many appointments there
 * are, not who comes.
 */
class CalendarController extends Controller
{
    public function __invoke(PractitionerRequest $request, ReadCalendar $calendar): Response
    {
        $request->validate(['date' => ['date_format:Y-m-d', 'after:1900-01-01'], 'view' => ['in:day,week,month']]);

        $date = $request->filled('date') ? PracticeClock::utc($request->query('date'))->setTimezone(config('practice.timezone')) : PracticeClock::now()->startOfDay();
        $view = $request->query('view', 'week');
        $practitioner = $request->practitioner();

        [$first, $last, $title, $previous, $next] = match ($view) {
            'day' => [$date, $date, $date->isoFormat('dddd D MMMM YYYY'), $date->subDay(), $date->addDay()],
            // Whole weeks, so it starts and ends with some days of the months around it.
            'month' => [
                $date->startOfMonth()->startOfWeek(),
                $date->endOfMonth()->endOfWeek()->startOfDay(),
                $date->isoFormat('MMMM YYYY'),
                $date->subMonthNoOverflow(),
                $date->addMonthNoOverflow(),
            ],
            default => [
                $monday = $date->startOfWeek(),
                $sunday = $monday->addDays(6),
                "{$monday->isoFormat('D MMMM')} – {$sunday->isoFormat('D MMMM YYYY')}",
                $date->subWeek(),
                $date->addWeek(),
            ],
        };

        $days = $calendar->handle($practitioner, $first, (int) $first->diffInDays($last) + 1);

        return Inertia::render($view === 'month' ? 'practice/Month' : 'practice/Calendar', [
            'practitioner' => $practitioner->id,
            'practitioners' => User::query()->treating()->get(['id', 'name']),
            'view' => $view,
            'date' => $date->toDateString(),
            'title' => $title,
            'previous' => $previous->toDateString(),
            'next' => $next->toDateString(),
            ...$view === 'month' ? [
                'days' => array_map(fn (array $day) => [...Arr::except($day, 'appointments'), 'booked' => count($day['appointments'])], $days),
                'canPlan' => Gate::allows('schedule', [$practitioner]),
            ] : ['days' => $days],
        ]);
    }
}
