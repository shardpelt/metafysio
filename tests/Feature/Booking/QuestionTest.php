<?php

use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Support\AppointmentLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->travelTo('2027-01-04 12:00');
    opened(1, '08:00', '17:00');
    $this->service = Service::factory()->create(['questions' => [
        ['text' => ['en' => 'What can we help you with?', 'nl' => 'Waarmee kunnen we helpen?'], 'kind' => 'text'],
        ['text' => ['en' => 'Did a doctor send you?'], 'kind' => 'yes_no', 'required' => true],
    ]]);
});

/** @param  list<string|list<string>|null>  $answers  in the order of the questions */
function answer(array $answers, string $locale = 'en'): TestResponse
{
    $service = test()->service->fresh();

    return test()->from("/{$locale}/book/{$service->id}/details?start=2027-01-11T09%3A00")->post("/{$locale}/book/{$service->id}", [
        'start' => '2027-01-11T09:00', 'name' => 'Made Up', 'birth_day' => '1', 'birth_month' => '5', 'birth_year' => '1990',
        'phone' => '560 1234', 'email' => 'made.up@example.com',
        'answers' => $service->questions->mapWithKeys(fn ($question, $i) => [$question->key() => $answers[$i] ?? null])->all(),
    ]);
}

test('the form asks what the practice wants to know, and keeps the answer with the question', function () {
    $this->get("/nl/book/{$this->service->id}/details?start=2027-01-11T09%3A00")
        ->assertSeeInOrder(['Over je bezoek', 'Waarmee kunnen we helpen?', 'Deze mag je overslaan.', 'Did a doctor send you?', 'Ja', 'Nee']);

    answer(["My back\r\nand neck", 'no'], 'nl')->assertSessionHasNoErrors();
    $this->service->update(['questions' => []]);

    expect(Appointment::sole()->answers)->toBe([
        ['question' => 'Waarmee kunnen we helpen?', 'answer' => "My back\r\nand neck"],
        ['question' => 'Did a doctor send you?', 'answer' => 'Nee'],
    ]);
});

test('a question that has to be answered says so, and what was typed is still there', function () {
    $this->followingRedirects();

    answer(['Sore back', null])->assertSee('Answer this question.')->assertSee('Sore back</textarea>', escape: false);
    expect(Appointment::query()->exists())->toBeFalse();
});

test('one that can be skipped is not kept when it is', function () {
    answer([null, 'yes'])->assertSessionHasNoErrors();

    expect(Appointment::sole()->answers)->toBe([['question' => 'Did a doctor send you?', 'answer' => 'Yes']]);
});

test('an answer to something else than yes or no is refused, and so is a list', function (mixed $answer) {
    answer(['', $answer])->assertSessionHasErrors();
})->with([['maybe'], [['yes']]]);

test('answers are encrypted, and only on the page of the appointment for staff', function () {
    answer(['Sore back', 'yes']);
    $appointment = Appointment::sole();

    expect(DB::table('appointments')->value('answers'))->not->toContain('Sore')
        ->and($appointment->toJson())->not->toContain('Sore');
    $this->followingRedirects()->get(AppointmentLink::to('show', $appointment, 'en'))->assertOk()->assertDontSee('Sore');
    $this->actingAsStaff()->get(route('practice.appointments.show', $appointment))
        ->assertInertia(fn ($page) => $page->where('appointment.answers.0.answer', 'Sore back'));
});

test('a follow-up counts only after the answer it waits for', function () {
    $this->service->update(['questions' => [
        ['text' => ['en' => 'Did you have an operation?'], 'kind' => 'yes_no', 'required' => true],
        ['text' => ['en' => 'When was it?'], 'kind' => 'line', 'required' => true, 'when' => 'yes'],
        ['text' => ['en' => 'Where does it hurt?', 'nl' => 'Waar doet het pijn?'], 'kind' => 'choices', 'options' => ['en' => "Neck\nLower back", 'nl' => "Nek\nOnderrug"]],
        ['text' => ['en' => 'Does it move to a leg?'], 'kind' => 'yes_no', 'when' => 'Lower back'],
    ]]);

    answer(['yes'])->assertSessionHasErrors();
    answer(['yes', 'In May', ['5']])->assertSessionHasErrors();
    expect(Appointment::query()->exists())->toBeFalse();

    // Typed, and then the answer above was changed: it was never asked.
    answer(['no', 'In May', ['0', '1'], 'yes'], 'nl')->assertSessionHasNoErrors();
    expect(Appointment::sole()->answers)->toBe([
        ['question' => 'Did you have an operation?', 'answer' => 'Nee'],
        ['question' => 'Waar doet het pijn?', 'answer' => 'Nek, Onderrug'],
        ['question' => 'Does it move to a leg?', 'answer' => 'Ja'],
    ]);
});

test('the same words after two different answers are two questions', function () {
    $this->service->update(['questions' => [
        ['text' => ['en' => 'An operation?'], 'kind' => 'yes_no'],
        ['text' => ['en' => 'When?'], 'kind' => 'line', 'when' => 'yes'],
        ['text' => ['en' => 'An accident?'], 'kind' => 'yes_no'],
        ['text' => ['en' => 'When?'], 'kind' => 'line', 'when' => 'yes'],
    ]]);

    answer(['yes', 'In May', 'yes', 'Last week'])->assertSessionHasNoErrors();

    expect(array_column(Appointment::sole()->answers, 'answer'))->toBe(['Yes', 'In May', 'Yes', 'Last week']);
});
