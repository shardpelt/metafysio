<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Content\Specialty;
use App\Models\Scheduling\OpeningHour;
use Illuminate\View\View;

class SpecialtyController extends Controller
{
    public function show(Specialty $specialty): View
    {
        abort_unless($specialty->is_published, 404);

        return view('site.specialty', [
            'specialty' => $specialty->load('service'),
            'openingHours' => OpeningHour::week(),
        ]);
    }
}
