<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * A tablet lies around in the practice. When nobody touched it for some minutes, this login answers nothing until the
 * password or the passkey is given again. The page itself covers what is on the screen (LockScreen.vue); this is what
 * makes that more than a curtain. The browser is told to keep no copy either.
 */
class LockWhenLeftAlone
{
    /** What it takes to unlock, or to leave. */
    private const array OPEN = ['password.confirm', 'password.confirm.store', 'passkey.confirm-options', 'passkey.confirm', 'logout'];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() !== null && ! $request->routeIs(self::OPEN)) {
            $session = $request->session();
            $seen = max($session->get('seen_at', now()->unix()), $session->get('auth.password_confirmed_at', 0));

            if (now()->unix() - $seen >= config('practice.lock_minutes') * 60) {
                return $this->locked($request);
            }

            $session->put('seen_at', now()->unix());
        }

        $response = $next($request);

        if ($request->user() !== null) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    private function locked(Request $request): Response
    {
        // A page that is open stays, with what was typed in it, and shows the lock.
        abort_if($request->inertia() || $request->expectsJson(), Response::HTTP_LOCKED);

        // Otherwise the back button would still show the page from before.
        Inertia::clearHistory();

        return redirect()->guest(route('password.confirm'));
    }
}
