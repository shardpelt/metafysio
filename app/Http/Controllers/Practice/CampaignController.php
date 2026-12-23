<?php

namespace App\Http\Controllers\Practice;

use App\Enums\Scheduling\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Scheduling\Appointment;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What each ad brought. Only counts: nobody has to know who came through which ad.
 */
class CampaignController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('practice/campaigns/Index', [
            'campaigns' => Appointment::query()
                ->whereNotNull('campaign')
                ->groupBy('campaign')
                ->orderByRaw('max(created_at) desc')
                ->toBase()
                ->selectRaw(
                    'campaign as code, count(*) as appointments, count(*) filter (where status = ?) as attended, count(*) filter (where status = ?) as cancelled',
                    [AppointmentStatus::Attended->value, AppointmentStatus::Cancelled->value],
                )
                ->get(),
            'example' => route('site.home', ['locale' => 'en', 'c' => 'spring-back']),
        ]);
    }
}
