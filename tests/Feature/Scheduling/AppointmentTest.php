<?php

use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use Illuminate\Database\QueryException;

beforeEach(function () {
    $this->appointment = Appointment::factory()->for(Service::factory()->create(['minutes' => 45]));
});

test('two appointments never overlap, whoever makes them', function (string $time) {
    $this->appointment->at('2027-01-04 09:00')->create();

    expect(fn () => $this->appointment->at($time)->create())->toThrow(QueryException::class, 'appointments_do_not_overlap');
})->with([
    'the same time' => '2027-01-04 09:00',
    'it starts during the other' => '2027-01-04 09:44',
    'it ends during the other' => '2027-01-04 08:16',
]);

test('one may start when the other ends', function () {
    foreach (['08:15', '09:00', '09:45'] as $time) {
        $this->appointment->at("2027-01-04 {$time}")->create();
    }

    expect(Appointment::count())->toBe(3);
});

test('a cancelled appointment frees its time', function () {
    $this->appointment->at('2027-01-04 09:00')->cancelled()->create();
    $this->appointment->at('2027-01-04 09:00')->create();

    expect(Appointment::query()->standing()->count())->toBe(1);
});

test('an appointment without a length is refused, because it would overlap nothing', function () {
    expect(fn () => $this->appointment->create(['ends_at' => fn (array $appointment) => $appointment['starts_at']]))
        ->toThrow(QueryException::class, 'appointments_are_possible');
});

test('an appointment given to a page as a whole says nothing about the person', function () {
    $appointment = $this->appointment->create(['guardian_name' => 'Example Guardian']);

    expect(array_keys($appointment->fresh()->toArray()))->toBe([
        'id', 'service_id', 'practitioner_id', 'starts_at', 'ends_at', 'status', 'price', 'locale', 'campaign', 'awaits_cancel_mail', 'mail_failed_at', 'reminded_at', 'created_at', 'updated_at',
    ]);
});
