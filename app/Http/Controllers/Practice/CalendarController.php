<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Scheduling\ReadCalendar;
use App\Http\Controllers\Controller;
use App\Support\PracticeClock;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function __invoke(Request $request, ReadCalendar $calendar): Response
    {
        $request->validate(['date' => ['date_format:Y-m-d'], 'view' => ['in:day,week']]);

        $date = $request->filled('date') ? PracticeClock::utc($request->query('date'))->setTimezone(config('practice.timezone')) : PracticeClock::now()->startOfDay();
        $view = $request->query('view', 'week');
        $first = $view === 'week' ? $date->startOfWeek() : $date;
        $days = $view === 'week' ? 7 : 1;

        return Inertia::render('practice/Calendar', [
            'view' => $view,
            'date' => $date->toDateString(),
            'title' => $view === 'week'
                ? "{$first->isoFormat('D MMMM')} – {$first->addDays(6)->isoFormat('D MMMM YYYY')}"
                : $first->isoFormat('dddd D MMMM YYYY'),
            'previous' => $date->subDays($days)->toDateString(),
            'next' => $date->addDays($days)->toDateString(),
            'days' => $calendar->handle($first, $days),
        ]);
    }
}
