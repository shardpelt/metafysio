<?php

use App\Actions\Scheduling\BookAppointment;
use App\Actions\Scheduling\MoveAppointment;
use App\Exceptions\TimeTaken;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\PracticeClock;
use Illuminate\Support\Facades\DB;

test('a time that was taken a moment ago is refused, and nothing else breaks', function () {
    $service = Service::factory()->create(['minutes' => 45]);
    $person = ['name' => 'Example Person', 'locale' => 'en'];

    app(BookAppointment::class)->handle($service, practitioner(), PracticeClock::utc('2027-01-11 09:00'), $person);

    expect(fn () => app(BookAppointment::class)->handle($service, practitioner(), PracticeClock::utc('2027-01-11 09:30'), $person))->toThrow(TimeTaken::class);

    app(BookAppointment::class)->handle($service, practitioner(), PracticeClock::utc('2027-01-11 09:45'), $person);
    // Someone else, in another room.
    app(BookAppointment::class)->handle($service, User::factory()->create(), PracticeClock::utc('2027-01-11 09:30'), $person);
    expect(Appointment::count())->toBe(3);
});

test('two at the very same moment: PostgreSQL stops one because both wait for each other, and that one hears that the time is taken', function () {
    // Laravel only tries again outside another transaction, so without the one that every test runs in.
    DB::rollBack();

    try {
        $first = Appointment::factory()->at('2027-01-11 09:00')->create();
        $tries = 0;
        Appointment::creating(function () use (&$tries) {
            if (++$tries === 1) {
                DB::statement("DO $$ BEGIN RAISE EXCEPTION 'deadlock detected' USING ERRCODE = '40P01'; END $$");
            }
        });

        expect(fn () => app(BookAppointment::class)->handle($first->service, $first->practitioner, $first->starts_at, ['name' => 'Example Person', 'locale' => 'en']))
            ->toThrow(TimeTaken::class)
            ->and($tries)->toBe(2);
    } finally {
        DB::statement('TRUNCATE users, services, audit_lines CASCADE');
    }
});

test('a move to a time that was just taken leaves the appointment as it was, also for what comes next', function () {
    [$mine, $theirs] = collect(['09:00', '14:00'])->map(fn (string $time) => Appointment::factory()->at("2027-01-11 {$time}")->create());

    expect(fn () => app(MoveAppointment::class)->handle($mine, $theirs->starts_at))->toThrow(TimeTaken::class)
        ->and($mine->starts_at)->toEqual(PracticeClock::utc('2027-01-11 09:00'));
});

test('what was agreed stays when the service changes', function () {
    $service = Service::factory()->create(['minutes' => 45, 'price' => '120.00']);
    $appointment = app(BookAppointment::class)->handle($service, practitioner(), PracticeClock::utc('2027-01-11 09:00'), ['name' => 'Example Person', 'locale' => 'en']);

    $service->update(['minutes' => 60, 'price' => '150.00']);

    expect($appointment->refresh())->price->toBe('120.00')->ends_at->toEqual(PracticeClock::utc('2027-01-11 09:45'));
});
