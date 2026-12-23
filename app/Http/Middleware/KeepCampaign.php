<?php

namespace App\Http\Middleware;

use App\Support\Languages;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * An ad links to a page with "?c=spring-back". The code goes along with every link of ours on the page, up to the
 * booking form, so that the appointment knows which ad brought it. In the address and not in a cookie: then there
 * is nothing on anyone's phone to ask consent for (docs/adr/0005). Done here, so that no link can be forgotten.
 */
class KeepCampaign
{
    /** The code in this address, or null when it is something else than a code. */
    public static function code(Request $request): ?string
    {
        $code = $request->query('c');

        return is_string($code) && preg_match('/^[a-z0-9-]{1,40}$/i', $code) ? Str::lower($code) : null;
    }

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $code = self::code($request);

        if (! $code) {
            return $response;
        }

        // Not the page of an appointment: its address is signed, and it already knows its campaign.
        $ours = preg_quote(url('/'), '~').'/(?:'.implode('|', Languages::codes()).')(?![^"/?#])(?!/appointments/)';

        if ($response instanceof RedirectResponse) {
            $response->setTargetUrl(preg_replace_callback("~^({$ours}[^#]*)~", fn (array $url) => self::add($url[1], $code), $response->getTargetUrl()));
        } elseif (str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->setContent(preg_replace_callback(
                "~(<(?:a|form)\b[^>]*?\b(?:href|action)=\")({$ours}[^\"#]*)~",
                fn (array $link) => $link[1].self::add($link[2], $code),
                (string) $response->getContent(),
            ));
        }

        return $response;
    }

    private static function add(string $address, string $code): string
    {
        // In HTML an "&" is written as "&amp;", but browsers read a plain one before "c=" the same way.
        return preg_match('/[?&;]c=/', $address) ? $address : $address.(str_contains($address, '?') ? '&' : '?')."c={$code}";
    }
}
