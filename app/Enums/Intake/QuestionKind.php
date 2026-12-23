<?php

namespace App\Enums\Intake;

/** How a question of the practice is answered. */
enum QuestionKind: string
{
    case Line = 'line';
    case Text = 'text';
    case YesNo = 'yes_no';
    case Choice = 'choice';
    case Choices = 'choices';

    /** Whether the practice writes the answers to choose from. */
    public function hasOptions(): bool
    {
        return $this === self::Choice || $this === self::Choices;
    }
}
