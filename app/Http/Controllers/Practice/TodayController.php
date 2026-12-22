<?php

namespace App\Http\Controllers\Practice;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('practice/Today', [
            'date' => now(config('practice.timezone'))->isoFormat('dddd D MMMM'),
        ]);
    }
}
