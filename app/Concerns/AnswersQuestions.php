<?php

namespace App\Concerns;

use App\Support\Question;
use Illuminate\Support\Collection;

/**
 * For the forms where a visitor answers the practice's own questions.
 */
trait AnswersQuestions
{
    /**
     * @return Collection<int, Question>
     */
    abstract protected function questions(): Collection;

    /**
     * What was answered, with the words of the question as this person read them.
     *
     * @return list<array{question: string, answer: string}>
     */
    public function answers(): array
    {
        $answers = [];

        foreach ($this->asked() as $question) {
            $answer = $question->words($this->validated("answers.{$question->key()}"));

            if ($answer !== null) {
                $answers[] = ['question' => (string) $question->text, 'answer' => $answer];
            }
        }

        return $answers;
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function answerRules(): array
    {
        return ['answers' => ['array'], ...$this->asked()->flatMap(fn (Question $question) => $question->rules())];
    }

    /**
     * Without the follow-ups to an answer they didn't give.
     *
     * @return Collection<int, Question>
     */
    private function asked(): Collection
    {
        return $this->questions()->filter(fn (Question $question) => $question->isAsked((array) $this->input('answers', [])));
    }
}
