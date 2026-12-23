<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Whose internet line a request comes from, to count tries with. Over IPv6 one line has endless addresses, which have
 * the first half in common. Over IPv4 it is the address.
 */
class InternetLine
{
    public static function of(Request $request): string
    {
        return IpUtils::anonymize($request->ip() ?? '::', v4Bytes: 0);
    }
}
