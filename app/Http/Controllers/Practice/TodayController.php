<?php

namespace App\Http\Controllers\Practice;

use App\Http\Controllers\Controller;
use App\Support\PracticeClock;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('practice/Today', [
            'date' => PracticeClock::now()->isoFormat('dddd D MMMM'),
        ]);
    }
}
