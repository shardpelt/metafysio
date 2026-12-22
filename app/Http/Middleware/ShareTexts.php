<?php

namespace App\Http\Middleware;

use App\Models\Content\Text;
use App\Models\Scheduling\OpeningHour;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every public page, and every part of it, the practice's texts as $texts['group.name'], and its week as
 * the text $openingHours.
 */
class ShareTexts
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        View::share(['texts' => Text::current(), 'openingHours' => OpeningHour::week()]);

        return $next($request);
    }
}
