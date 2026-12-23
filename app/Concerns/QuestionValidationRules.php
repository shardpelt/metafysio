<?php

namespace App\Concerns;

use App\Enums\Intake\QuestionKind;
use App\Support\Languages;
use App\Support\Question;
use App\Support\TranslatedText;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * For the pages where the practice writes its own questions.
 */
trait QuestionValidationRules
{
    /**
     * @return array<string, list<mixed>>
     */
    protected function questionRules(int $most): array
    {
        return [
            'questions' => ['array', 'list', "max:{$most}"],
            ...TranslatedText::rules('questions.*.text', max: 200, required: true),
            'questions.*.kind' => ['required', Rule::enum(QuestionKind::class)],
            'questions.*.required' => ['sometimes', 'accepted'],
            ...TranslatedText::rules('questions.*.options', max: 1000),
            'questions.*.when' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * What one field can't tell by itself.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->has('questions*')) {
                return;
            }

            foreach (Question::list($validator->getData()['questions']) as $i => $question) {
                if ($question->kind->hasOptions()) {
                    $this->checkOptions($validator, $i, $question);
                }

                if ($question->when !== null && ! in_array($question->when, $question->above?->triggers() ?? [], true)) {
                    $validator->errors()->add("questions.{$i}.when", __('The question above has no such answer. Choose again when to ask this.'));
                }
            }
        }];
    }

    private function checkOptions(Validator $validator, int $i, Question $question): void
    {
        $main = $question->triggers();

        if (count($main) < 2 || $main !== array_unique($main)) {
            $validator->errors()->add("questions.{$i}.options.".Languages::main(), __('Write at least two different answers, each on a line of its own.'));
        }

        foreach ($question->options->toArray() as $locale => $lines) {
            if (count(Question::lines($lines)) !== count($main)) {
                $validator->errors()->add("questions.{$i}.options.{$locale}", __('Write as many answers here as in the first language: :count.', ['count' => count($main)]));
            }
        }
    }
}
