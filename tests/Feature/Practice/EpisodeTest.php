<?php

use App\Enums\Dossier\Region;
use App\Enums\Scheduling\AppointmentStatus;
use App\Models\Dossier\Complaint;
use App\Models\Dossier\Episode;
use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2027-01-11 12:00');
    $this->actingAsStaff();
    $this->patient = Patient::factory()->create();
    $this->complaint = Complaint::factory()->create(['region' => Region::Shoulder, 'name' => 'Frozen shoulder']);
});

test('an episode opened at a visit has that visit in it', function () {
    $visit = Appointment::factory()->for($this->patient)->at('2027-01-08 08:00')->create();

    $this->get(route('practice.patients.episodes.create', ['patient' => $this->patient, 'appointment' => $visit->id]))
        ->assertInertia(fn (Assert $page) => $page->where('appointment', $visit->id)->where('day', '2027-01-08')->where('complaints.0.name', 'Frozen shoulder'));
    $this->post(route('practice.patients.episodes.store', $this->patient), [
        'complaint_id' => $this->complaint->id, 'side' => 'left', 'opened_on' => '2027-01-11', 'diagnosis' => 'Capsulitis', 'appointment' => $visit->id,
    ])->assertRedirect(route('practice.episodes.show', $episode = Episode::sole()));

    expect($visit->fresh()->episode->is($episode))->toBeTrue()
        ->and(DB::table('episodes')->value('diagnosis'))->not->toContain('Capsulitis');
    $this->get(route('practice.episodes.show', $episode))->assertInertia(fn (Assert $page) => $page
        ->where('episode.diagnosis', 'Capsulitis')->where('episode.side', 'left')->where('appointments.0.id', $visit->id));
});

test('the complaints to choose from start with what this practice sees most, then by name', function () {
    [$cuff, $bursitis] = array_map(fn (string $name) => Complaint::factory()->create(['region' => Region::Shoulder, 'name' => $name]), ['Rotator cuff', 'Bursitis']);
    Complaint::factory()->create(['name' => 'Not used any more', 'is_hidden' => true]);
    Episode::factory()->count(2)->for($cuff)->create();
    Episode::factory()->for($this->complaint)->create();

    $this->get(route('practice.patients.episodes.create', $this->patient))->assertInertia(fn (Assert $page) => $page
        ->where('complaints', array_map(fn (Complaint $one) => ['id' => $one->id, 'region' => 'shoulder', 'name' => $one->name], [$cuff, $this->complaint, $bursitis])));
});

test('only visits that someone came to are counted', function () {
    $episode = Episode::factory()->for($this->patient)->create(['approved_visits' => 9]);
    Episode::factory()->for($this->patient)->create(['opened_on' => '2020-01-06']);

    foreach (['Attended', 'Missed', 'Attended', 'Booked'] as $day => $status) {
        Appointment::factory()->for($this->patient)->for($episode)->at('2027-01-0'.($day + 4).' 09:00')->create(['status' => constant(AppointmentStatus::class."::{$status}")]);
    }

    $this->get(route('practice.patients.show', $this->patient))->assertInertia(fn (Assert $page) => $page
        ->where('episodes.0.visits', 2)->where('episodes.0.approved', 9)->where('episodes.1.visits', 0));
});

test('a visit can only be in an episode of its own patient', function () {
    $visit = Appointment::factory()->for($this->patient)->create();
    $theirs = Episode::factory()->create();
    $own = Episode::factory()->for($this->patient)->create();
    $choose = fn (?Episode $episode) => $this->put(route('practice.appointments.episode.update', $visit), ['episode' => $episode?->id]);

    $choose($theirs)->assertSessionHasErrors('episode');
    $choose($own)->assertRedirect(route('practice.appointments.show', $visit));
    expect($visit->fresh()->episode_id)->toBe($own->id);
    $visit->refresh()->linkTo($this->patient);
    expect($visit->fresh()->episode_id)->toBe($own->id);

    // The wrong patient was linked: the episode goes with it.
    $visit->refresh()->linkTo(Patient::factory()->create());
    expect($visit->fresh()->episode_id)->toBeNull();
    $choose($own)->assertSessionHasErrors('episode');

    expect(fn () => $visit->putIn($own))->toThrow(QueryException::class);
});

test('an episode is not opened at a visit of someone else', function () {
    $theirs = Appointment::factory()->for(Patient::factory())->create();

    $this->post(route('practice.patients.episodes.store', $this->patient), ['complaint_id' => $this->complaint->id, 'opened_on' => '2027-01-11', 'appointment' => $theirs->id])
        ->assertSessionHasErrors('appointment');
});

test('a visit without a patient has no episode', function () {
    $visit = Appointment::factory()->create();

    $this->put(route('practice.appointments.episode.update', $visit))->assertConflict();
    expect(fn () => $visit->putIn(Episode::factory()->create()))->toThrow(QueryException::class);
});

test('the next visit is in the same episode, unless that is closed', function () {
    $episode = Episode::factory()->for($this->patient)->create(['opened_on' => '2026-12-01']);
    $visit = Appointment::factory()->for($this->patient)->for($episode)->at('2027-01-11 08:00')->create();
    $next = fn () => $this->get(route('practice.appointments.create', ['from' => $visit->id]));
    $details = ['service_id' => $visit->service_id, 'practitioner' => $visit->practitioner_id, 'date' => '2027-01-18', 'time' => '09:00', 'name' => 'Ana Example', 'phone' => '5601234', 'locale' => 'en', 'patient_id' => $this->patient->id];

    $next()->assertInertia(fn (Assert $page) => $page->where('proposal.episode_id', $episode->id));
    $this->post(route('practice.appointments.store'), [...$details, 'episode_id' => Episode::factory()->create()->id])->assertSessionHasErrors('episode_id');
    $this->post(route('practice.appointments.store'), [...$details, 'episode_id' => $episode->id])->assertSessionHasNoErrors();
    expect($episode->appointments()->count())->toBe(2);

    $this->put(route('practice.episodes.update', $episode), ['complaint_id' => $episode->complaint_id, 'opened_on' => '2026-12-01', 'closed_on' => '2027-01-11'])->assertSessionHasNoErrors();
    $next()->assertInertia(fn (Assert $page) => $page->where('proposal.episode_id', null));
});

test('an episode cannot end before it began', function () {
    $episode = Episode::factory()->for($this->patient)->create();

    $this->put(route('practice.episodes.update', $episode), ['complaint_id' => $episode->complaint_id, 'opened_on' => '2027-01-11', 'closed_on' => '2027-01-10'])
        ->assertSessionHasErrors('closed_on');
});

test('only an episode without visits can be removed, and a patient with an episode stays', function () {
    $episode = Episode::factory()->for($this->patient)->create();
    $visit = Appointment::factory()->for($this->patient)->for($episode)->create();

    $this->delete(route('practice.episodes.destroy', $episode))->assertConflict();
    $visit->putIn(null);
    $visit->delete();
    $this->delete(route('practice.patients.destroy', $this->patient))->assertConflict();
    $this->delete(route('practice.episodes.destroy', $episode))->assertRedirect(route('practice.patients.show', $this->patient));
    $this->delete(route('practice.patients.destroy', $this->patient))->assertRedirect(route('practice.patients.index'));
});

test('the log of a patient has their episodes in it', function () {
    $episode = Episode::factory()->for($this->patient)->create();

    $this->get(route('practice.audit.index', ['patient' => $this->patient->id]))
        ->assertInertia(fn (Assert $page) => $page->where('lines.data.0.subject_type', 'episodes')->where('lines.data.0.subject_id', $episode->id));
});

test('the main practitioner keeps the list of complaints, and a hidden one stays with who has it', function () {
    $this->post(route('practice.complaints.store'), ['region' => 'shoulder', 'name' => 'Frozen shoulder'])->assertSessionHasErrors('name');
    $this->post(route('practice.complaints.store'), ['region' => 'knee', 'name' => 'Runner’s knee'])->assertSessionHasNoErrors();

    $episode = Episode::factory()->for($this->patient)->for($this->complaint)->create();
    $this->put(route('practice.complaints.update', $this->complaint), ['region' => 'shoulder', 'name' => 'Frozen shoulder', 'is_hidden' => '1'])->assertSessionHasNoErrors();

    $this->get(route('practice.patients.episodes.create', $this->patient))->assertInertia(fn (Assert $page) => $page->has('complaints', 1));
    $this->get(route('practice.episodes.edit', $episode))->assertInertia(fn (Assert $page) => $page->has('complaints', 2));
    $this->get(route('practice.complaints.index'))->assertInertia(fn (Assert $page) => $page->has('complaints', 2));

    // A box without its tick isn't sent at all.
    $this->put(route('practice.complaints.update', $this->complaint), ['region' => 'shoulder', 'name' => 'Frozen shoulder'])->assertSessionHasNoErrors();
    expect($this->complaint->refresh()->is_hidden)->toBeFalse();
});
