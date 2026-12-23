<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * How a visitor proves that an email address is theirs: a link in an email, instead of a password. The link holds
 * nothing about them, only a code that we remember for half an hour.
 */
final class VisitorLogin
{
    public const int MINUTES = 30;

    /** The key in the session of the address that was proven. */
    public const string SESSION = 'visitor_email';

    /** The code for the link to this address. */
    public static function code(string $email): string
    {
        Cache::put(self::key($code = Str::random(40)), Crypt::encryptString($email), now()->addMinutes(self::MINUTES));

        return $code;
    }

    /** Whose code it is, or null when it is too old or made up. */
    public static function email(string $code): ?string
    {
        $email = Cache::get(self::key($code));

        return is_string($email) ? Crypt::decryptString($email) : null;
    }

    private static function key(string $code): string
    {
        return 'visitor-login:'.hash('sha256', $code);
    }
}
