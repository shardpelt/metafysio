<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Content\Specialty;
use Illuminate\Http\Response;

/** Every page that search engines may show, for the robots that ask. */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $pages = [
            ['site.home', []],
            ...Specialty::query()->published()->listed()->get()->map(fn (Specialty $specialty) => ['site.specialties.show', ['specialty' => $specialty->slug]]),
            ...config('practice.booking.open') ? [['booking.services.index', []]] : [],
        ];

        return response()->view('site.sitemap', ['pages' => $pages])->header('Content-Type', 'application/xml');
    }
}
