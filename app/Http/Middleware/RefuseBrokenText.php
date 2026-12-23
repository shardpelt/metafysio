<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/**
 * Refuses bytes that are no text: half a character, or a zero byte. No browser sends them and PostgreSQL can't keep
 * them, so on nearly every form they would be an error, with an email to the owner.
 */
class RefuseBrokenText extends TransformsRequest
{
    /**
     * Transform the given value.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return mixed
     */
    protected function transform($key, $value)
    {
        abort_if(! mb_check_encoding([$key, $value], 'UTF-8') || str_contains($key.$value, "\0"), 400);

        return $value;
    }
}
