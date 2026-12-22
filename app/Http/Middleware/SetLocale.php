<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Number;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows the site in the language of the URL, and keeps links on the page in that language.
 */
class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');

        app()->setLocale($locale);
        Number::useLocale($locale);
        URL::defaults(['locale' => $locale]);

        // Controllers get their own parameters only, not the language first.
        $request->route()->forgetParameter('locale');

        return $next($request);
    }
}
