<?php

namespace App\Support;

use App\Enums\Scheduling\QuestionKind;
use JsonSerializable;

/**
 * A question of the practice's own on the booking form of a service. The service keeps its questions in one jsonb
 * column, and an appointment keeps the words of the question next to the answer, so changing one changes no answer.
 */
final readonly class BookingQuestion implements JsonSerializable
{
    /** At most this many for a service: a form that asks more loses people. A longer list comes after booking. */
    public const int MOST = 5;

    public TranslatedText $text;

    public QuestionKind $kind;

    public bool $required;

    /**
     * @param  array{text: array<string, string|null>, kind: string, required?: mixed}  $question
     */
    public function __construct(array $question)
    {
        $this->text = new TranslatedText($question['text']);
        $this->kind = QuestionKind::from($question['kind']);
        $this->required = (bool) ($question['required'] ?? false);
    }

    /** Its name in the form. A question that the practice changes in the meantime is another one, so no answer ends up under the wrong one. */
    public function key(): string
    {
        return substr(hash('sha256', (string) json_encode($this)), 0, 12);
    }

    /**
     * @return array{text: array<string, string>, kind: string, required: bool}
     */
    public function jsonSerialize(): array
    {
        return ['text' => $this->text->toArray(), 'kind' => $this->kind->value, 'required' => $this->required];
    }
}
