<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Content\Specialty;
use App\Models\Scheduling\OpeningHour;
use App\Models\Scheduling\Service;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('site.home', [
            'specialties' => Specialty::query()->published()->listed()->get(),
            'services' => Service::query()->published()->listed()->get(),
            'openingHours' => OpeningHour::week(),
        ]);
    }
}
