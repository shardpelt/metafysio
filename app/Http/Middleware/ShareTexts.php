<?php

namespace App\Http\Middleware;

use App\Models\Content\Text;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every public page, and every part of it, the practice's texts as $texts['group.name'].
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
        View::share('texts', Text::current());

        return $next($request);
    }
}
