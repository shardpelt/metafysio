<?php

use App\Enums\Scheduling\AppointmentStatus;
use App\Mail\AppointmentReminder;
use App\Models\Intake\Intake;
use App\Models\Intake\Questionnaire;
use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Support\AppointmentLink;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->travelTo('2027-01-04 12:00');
    $this->questionnaire = Questionnaire::factory()->create(['name' => 'Shockwave', 'questions' => [
        ['text' => ['en' => 'Since when does it hurt?', 'nl' => 'Sinds wanneer doet het pijn?'], 'kind' => 'line', 'required' => true],
    ]]);
    $this->appointment = Appointment::factory()
        ->for(Service::factory()->create(['questionnaire_id' => $this->questionnaire->id]))
        ->at('2027-01-11 09:00')->create();
    $this->page = fn (string $page = 'intake', string $locale = 'en') => AppointmentLink::to($page, $this->appointment, $locale);
    $this->given = fn (string $answer) => ['answers' => [$this->questionnaire->fresh()->questions[0]->key() => $answer]];
});

test('the booker answers the questions once, and nobody can read the answers back there', function () {
    $this->get(($this->page)('show', 'nl'))->assertSee('Beantwoord de vragen')->assertSee(($this->page)('intake', 'nl'));
    $this->get(($this->page)('intake', 'nl'))->assertSee('Sinds wanneer doet het pijn?')->assertDontSee('Shockwave')->assertDontSee($this->appointment->name);

    $this->post(($this->page)('intake', 'nl'), ($this->given)('Since May'))->assertRedirect(($this->page)('show', 'nl'));
    $this->get(($this->page)('show', 'nl'))->assertSee('We hebben je antwoorden.')->assertDontSee('Since May');
    $this->get(($this->page)('show', 'nl'))->assertDontSee('Beantwoord de vragen');
    $this->get(($this->page)('intake', 'nl'))->assertRedirect(($this->page)('show', 'nl'));

    // The second tap, or someone with the same link.
    $this->post(($this->page)(), ($this->given)('Something else'))->assertRedirect(($this->page)('show'));

    expect(Intake::sole())->name->toBe('Shockwave')->answers->toBe([['question' => 'Sinds wanneer doet het pijn?', 'answer' => 'Since May']])
        ->and(DB::table('intakes')->value('answers'))->not->toContain('Since May');
});

test('answers that came too late are not thanked for, and nobody learns by guessing which there are', function () {
    $first = 'We already have the answers that were sent first';

    $this->followingRedirects()->post(($this->page)(), ($this->given)('Since May'))->assertSee('We have your answers.')->assertDontSee($first);
    // The second tap, and then a correction.
    $this->followingRedirects()->post(($this->page)(), ($this->given)('Since May'))->assertSee('We have your answers.')->assertDontSee($first);
    $this->followingRedirects()->post(($this->page)(), ($this->given)('Since June'))->assertSee($first)->assertDontSee('We have your answers.');

    // Someone else with the link, who guesses right.
    $this->flushSession();
    $this->followingRedirects()->post(($this->page)(), ($this->given)('Since May'))->assertSee($first)->assertDontSee('We have your answers.');

    expect(Intake::sole()->answers[0]['answer'])->toBe('Since May');
});

test('what is missing is said, and nothing is kept', function () {
    $this->from(($this->page)())->followingRedirects()->post(($this->page)(), ($this->given)(''))
        ->assertSee('Not sent yet.')->assertSee('Answer this question.');

    expect(Intake::query()->exists())->toBeFalse();
});

test('without its own link the page does not open, and after the visit starts nothing does', function () {
    $this->get("/en/appointments/{$this->appointment->id}/questions")->assertForbidden();
    $this->post("/en/appointments/{$this->appointment->id}/questions")->assertForbidden();

    $address = ($this->page)();
    $this->travelTo('2027-01-11 13:01');
    $this->get($address)->assertForbidden();
});

test('there is nothing to answer without a questionnaire, or for a cancelled appointment', function () {
    $this->appointment->update(['status' => AppointmentStatus::Cancelled]);
    $this->get(($this->page)())->assertRedirect();
    $this->post(($this->page)(), ($this->given)('Since May'));

    $this->appointment->update(['status' => AppointmentStatus::Booked]);
    $this->appointment->service->update(['questionnaire_id' => null]);
    $this->get(($this->page)('show'))->assertDontSee('A few questions');
    $this->post(($this->page)());

    expect(Intake::query()->exists())->toBeFalse();
});

test('emails say that there are questions until they are answered, and never which', function () {
    $mail = fn () => (new AppointmentReminder($this->appointment->fresh()))->render();

    expect($mail())->toContain('We have a few questions for you')->not->toContain('Shockwave')->not->toContain('hurt');

    $this->post(($this->page)(), ($this->given)('Since May'));
    expect($mail())->not->toContain('We have a few questions for you');
});

test('staff read the answers with the appointment, as they were given', function () {
    $this->actingAsStaff();
    $page = fn () => $this->get(route('practice.appointments.show', $this->appointment));
    $page()->assertInertia(fn ($page) => $page->where('awaitsIntake', true)->where('intake', null));

    $this->post(($this->page)(), ($this->given)('Since May'));
    $this->questionnaire->update(['name' => 'Another name', 'questions' => [['text' => ['en' => 'Something else?'], 'kind' => 'line']]]);

    $patient = Patient::factory()->create();
    $this->appointment->linkTo($patient);
    $this->get(route('practice.patients.show', $patient))->assertInertia(fn ($page) => $page->where('appointments.0.intake', true));

    $page()->assertInertia(fn ($page) => $page->where('awaitsIntake', false)->where('intake.name', 'Shockwave')
        ->where('intake.answers', [['question' => 'Since when does it hurt?', 'answer' => 'Since May']]));
});
