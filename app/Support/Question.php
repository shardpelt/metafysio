<?php

namespace App\Support;

use App\Enums\Intake\QuestionKind;
use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use JsonSerializable;

/**
 * A question of the practice's own, on the booking form of a service or in a questionnaire. Whatever asks them keeps
 * them in one jsonb column, in order. Who answers gets the words kept next to the answer, so changing a question
 * changes no answer.
 *
 * A question with "when" is a follow-up: it is only asked after that answer to the nearest question above it that is
 * no follow-up itself.
 */
final readonly class Question implements Castable, JsonSerializable
{
    /** What fits in one answer that someone types, by kind. */
    public const array LENGTHS = ['line' => 200, 'text' => 2000];

    public TranslatedText $text;

    public QuestionKind $kind;

    public bool $required;

    /** One answer to choose from on each line. */
    public TranslatedText $options;

    /** The answer above after which it is asked: "yes", "no", or an option in the main language. */
    public ?string $when;

    /**
     * @param  array{text: array<string, string|null>, kind: string, required?: mixed, options?: array<string, string|null>, when?: string|null}  $question
     */
    public function __construct(array $question, public ?self $above = null)
    {
        $this->text = new TranslatedText($question['text']);
        $this->kind = QuestionKind::from($question['kind']);
        $this->required = (bool) ($question['required'] ?? false);
        $this->options = new TranslatedText($this->kind->hasOptions() ? $question['options'] ?? [] : []);
        $this->when = $question['when'] ?? null;
    }

    /**
     * @param  array<int, array{text: array<string, string|null>, kind: string, required?: mixed, options?: array<string, string|null>, when?: string|null}>  $questions
     * @return Collection<int, self>
     */
    public static function list(array $questions): Collection
    {
        $above = null;
        $list = new Collection;

        foreach ($questions as $question) {
            $list->push($question = new self($question, isset($question['when']) ? $above : null));
            $above = $question->when === null ? $question : $above;
        }

        return $list;
    }

    /** Its name in the form. A question that the practice changes in the meantime is another one, so no answer ends up under the wrong one. */
    public function key(): string
    {
        return substr(hash('sha256', json_encode([$this, $this->above], JSON_THROW_ON_ERROR)), 0, 12);
    }

    /**
     * What can be answered, as the form sends it => as this person reads it. Empty when they type the answer.
     *
     * @return array<array-key, string>
     */
    public function answers(): array
    {
        if ($this->kind === QuestionKind::YesNo) {
            return ['yes' => __('Yes'), 'no' => __('No')];
        }

        $main = self::lines($this->options->toArray()[Languages::main()] ?? '');
        $own = self::lines((string) $this->options);

        return count($own) === count($main) ? $own : $main;
    }

    /**
     * What a follow-up can wait for, in the same order.
     *
     * @return list<string>
     */
    public function triggers(): array
    {
        return $this->kind === QuestionKind::YesNo ? ['yes', 'no'] : self::lines($this->options->toArray()[Languages::main()] ?? '');
    }

    /** The answer above, as the form sends it, that makes this one appear. */
    public function trigger(): string|int|null
    {
        return $this->above ? array_combine($this->above->triggers(), array_keys($this->above->answers()))[$this->when] ?? null : null;
    }

    /**
     * Whether someone who gave these answers was asked it.
     *
     * @param  array<array-key, mixed>  $given  key => as the form sends it
     */
    public function isAsked(array $given): bool
    {
        return $this->above === null
            || in_array((string) $this->trigger(), array_map(strval(...), array_filter((array) ($given[$this->above->key()] ?? []), is_scalar(...))), true);
    }

    /**
     * Validation rules for its answer.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $name = "answers.{$this->key()}";
        $presence = $this->required ? 'required' : 'nullable';
        $offered = Rule::in(array_keys($this->answers()));

        return match ($this->kind) {
            QuestionKind::Choices => [$name => [$presence, 'array'], "{$name}.*" => ['string', 'distinct', $offered]],
            QuestionKind::YesNo, QuestionKind::Choice => [$name => [$presence, 'string', $offered]],
            // A browser counts the end of a line once and sends it as two.
            QuestionKind::Line, QuestionKind::Text => [$name => [$presence, 'string', 'max:'.self::LENGTHS[$this->kind->value] * 2]],
        };
    }

    /**
     * The words of a checked answer. Null when it was skipped.
     *
     * @param  string|list<string>|null  $given
     */
    public function words(string|array|null $given): ?string
    {
        if ($given === null || $given === []) {
            return null;
        }

        return $this->answers() === []
            ? implode('', (array) $given)
            : implode(', ', array_map(fn (string $one) => $this->answers()[$one], (array) $given));
    }

    /**
     * @return array{text: array<string, string>, kind: string, required: bool, options: array<string, string>, when: string|null}
     */
    public function jsonSerialize(): array
    {
        return [
            'text' => $this->text->toArray(),
            'kind' => $this->kind->value,
            'required' => $this->required,
            'options' => $this->options->toArray(),
            'when' => $this->when,
        ];
    }

    /**
     * @return list<string>
     */
    public static function lines(string $text): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/\R/', $text) ?: []), filled(...)));
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return CastsAttributes<Collection<int, self>, iterable<mixed>>
     */
    public static function castUsing(array $arguments): CastsAttributes
    {
        return new class implements CastsAttributes
        {
            /**
             * @return Collection<int, Question>
             */
            public function get(Model $model, string $key, mixed $value, array $attributes): Collection
            {
                return Question::list(json_decode($value ?? '[]', true));
            }

            public function set(Model $model, string $key, mixed $value, array $attributes): string
            {
                return json_encode(Question::list(json_decode(json_encode($value, JSON_THROW_ON_ERROR), true)), JSON_THROW_ON_ERROR);
            }
        };
    }
}
