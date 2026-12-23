<?php

namespace App\Http\Middleware;

use App\Enums\Records\AuditAction;
use App\Models\Records\AuditLine;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Writes down who opened a page with people's data on it. The address says which one: it never holds anything
 * personal itself, only ids and dates. When the line can't be written, the page isn't shown.
 */
class LogLook
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && $response->isSuccessful()) {
            AuditLine::create([
                'user_id' => $request->user()->id,
                'action' => AuditAction::Opened,
                'address' => $request->getRequestUri(),
            ]);
        }

        return $response;
    }
}
