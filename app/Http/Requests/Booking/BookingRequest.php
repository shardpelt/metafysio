<?php

namespace App\Http\Requests\Booking;

use App\Enums\Scheduling\QuestionKind;
use App\Models\Scheduling\Service;
use App\Support\BookingQuestion;
use App\Support\PhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Collection;

class BookingRequest extends VisitorRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'start' => ['required', 'date_format:Y-m-d\TH:i'],
            // Empty when it doesn't matter who.
            'practitioner' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['date_format:Y-m-d', 'after:1900-01-01', 'before:tomorrow'],
            'phone' => ['required', 'string', PhoneNumber::RULE],
            'email' => ['required', 'string', 'email:filter', 'max:200'],
            // The law wants a parent or guardian to agree (docs/privacy-and-law.md). With an adult we don't keep one.
            ...$this->isForMinor() ? [
                'guardian_name' => ['required', 'string', 'max:100'],
                'guardian_phone' => ['required', 'string', PhoneNumber::RULE],
                'guardian_agrees' => ['accepted'],
            ] : [],
            'answers' => ['array'],
            ...$this->questions()->mapWithKeys(fn (BookingQuestion $question) => ["answers.{$question->key()}" => [
                $question->required ? 'required' : 'nullable',
                'string',
                // A browser counts the end of a line once and sends it as two.
                $question->kind === QuestionKind::YesNo ? 'in:yes,no' : 'max:'.$question->kind->length() * 2,
            ]]),
            // People don't see this field; robots fill it in. A browser might too, so the refusal says so.
            'website' => ['prohibited'],
        ];
    }

    /**
     * Get custom messages for validator errors: one per field, whatever is wrong with it.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start' => __('Choose a time first.'),
            'name' => __('Fill in the name of who comes.'),
            'date_of_birth' => __('Fill in the day, the month and the whole year, like 14 5 1990.'),
            'phone' => __('Fill in a phone number, like 560 1234 or +31 6 12345678.'),
            'email' => __('Fill in an email address, like name@example.com.'),
            'guardian_name' => __('Someone under 18 needs a parent or guardian. Fill in their name.'),
            'guardian_phone' => __('Fill in the phone number of the parent or guardian.'),
            'guardian_agrees' => __('Someone under 18 can come when a parent or guardian agrees.'),
            'answers.*' => __('Answer this question.'),
            'website' => __('This did not work. Please try again, or call us.'),
        ];
    }

    /**
     * Who comes and how to reach the booker, as an appointment keeps it.
     *
     * @return array<string, string>
     */
    public function person(): array
    {
        return $this->safe(['name', 'date_of_birth', 'phone', 'email', 'guardian_name', 'guardian_phone']);
    }

    /**
     * What was answered, with the words of the question as this person read them.
     *
     * @return list<array{question: string, answer: string}>
     */
    public function answers(): array
    {
        return array_values($this->questions()
            ->map(fn (BookingQuestion $question) => ['question' => (string) $question->text, 'answer' => match ([$question->kind, $answer = $this->validated("answers.{$question->key()}")]) {
                [QuestionKind::YesNo, 'yes'] => __('Yes'),
                [QuestionKind::YesNo, 'no'] => __('No'),
                default => $answer,
            }])
            ->whereNotNull('answer')
            ->all());
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['date_of_birth' => $this->birthday()]);
    }

    protected function sender(): string
    {
        return $this->validated('email');
    }

    /**
     * @return Collection<int, BookingQuestion>
     */
    private function questions(): Collection
    {
        $service = $this->route('service');

        return $service instanceof Service ? $service->questions : new Collection;
    }

    /**
     * Under 18 on the day of the visit. Dates written as year, month, day can be compared as text.
     */
    private function isForMinor(): bool
    {
        return $this->birthday(yearsLater: 18) > $this->input('start');
    }

    /** The day of birth is three fields, because leafing back forty years in a phone's calendar takes too long. */
    private function birthday(int $yearsLater = 0): string
    {
        return sprintf('%04d-%02d-%02d', $this->integer('birth_year') + $yearsLater, $this->integer('birth_month'), $this->integer('birth_day'));
    }
}
