<?php

namespace App\Support;

/**
 * Stretches of time, each a start and an end: moments, or texts such as "08:00".
 */
final class Stretches
{
    /**
     * The same time with as few stretches as possible: those that overlap or touch become one.
     *
     * @template T
     *
     * @param  iterable<array{T, T}>  $stretches
     * @return list<array{T, T}> in order
     */
    public static function merge(iterable $stretches): array
    {
        $merged = [];

        foreach (collect($stretches)->sortBy(fn (array $stretch) => $stretch[0]) as [$from, $until]) {
            $last = array_key_last($merged);

            if ($last !== null && $from <= $merged[$last][1]) {
                $merged[$last][1] = max($merged[$last][1], $until);
            } else {
                $merged[] = [$from, $until];
            }
        }

        return $merged;
    }
}
