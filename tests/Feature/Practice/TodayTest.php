<?php

use App\Enums\Scheduling\AppointmentStatus;
use App\Models\Dossier\Episode;
use App\Models\Scheduling\Appointment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('today is the day in Aruba, not in UTC', function () {
    $this->travelTo('2027-03-02 02:30:00 UTC');

    $this->actingAsStaff()
        ->get(route('practice.today'))
        ->assertInertia(fn (Assert $page) => $page->where('date', 'Monday 1 March'));
});

test('today opens on who is being treated or comes next, of your own patients', function () {
    $this->travelTo('2027-01-11 13:20');
    $this->actingAsStaff();
    $me = auth()->user();
    $episode = Episode::factory()->create();
    $at = fn (string $time, array $values = [], ?User $with = null) => Appointment::factory()->for($with ?? $me, 'practitioner')->at("2027-01-11 {$time}")->create($values);

    $at('08:00', ['name' => 'Was here']);
    $at('09:15', ['name' => 'Someone else’s'], User::factory()->create());
    $now = $at('09:00', ['name' => 'Ana Example', 'patient_id' => $episode->patient_id, 'episode_id' => $episode->id]);
    $later = $at('10:00', ['name' => 'Ben Example']);
    Appointment::factory()->for($me, 'practitioner')->at('2027-01-12 09:00')->create();
    $next = fn () => $this->get(route('practice.today'));

    $next()->assertInertia(fn (Assert $page) => $page->where('next.name', 'Ana Example')->where('next.now', true)->where('next.episode.visits', 0));

    $now->update(['status' => AppointmentStatus::Attended]);
    $next()->assertInertia(fn (Assert $page) => $page->where('next.name', 'Ben Example')->where('next.now', false)->where('next.episode', null));

    $later->update(['status' => AppointmentStatus::Cancelled]);
    $next()->assertInertia(fn (Assert $page) => $page->where('next', null));
});
