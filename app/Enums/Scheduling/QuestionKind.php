<?php

namespace App\Enums\Scheduling;

/** How a booking question is answered. */
enum QuestionKind: string
{
    case Line = 'line';
    case Text = 'text';
    case YesNo = 'yes_no';

    /** The longest answer that fits. */
    public function length(): int
    {
        return match ($this) {
            self::Line => 200,
            self::Text => 2000,
            self::YesNo => 3,
        };
    }
}
