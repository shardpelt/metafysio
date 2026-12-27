<?php

use App\Actions\Dossier\OpenEpisode;
use App\Actions\Patients\AddPatient;
use App\Actions\Records\EraseDossier;
use App\Actions\Records\RemoveEpisode;
use App\Actions\Records\RemovePatient;
use App\Actions\Scheduling\BookAppointment;
use App\Actions\Scheduling\MoveAppointment;
use App\Enums\Scheduling\AppointmentStatus;
use App\Exceptions\TimeTaken;
use App\Models\Dossier\Complaint;
use App\Models\Dossier\Episode;
use App\Models\Patients\Patient;
use App\Models\Records\Erasure;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\PracticeClock;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;

/*
 * Several people at the very same moment, each in a process with a connection of its own: only then can they wait for
 * each other. They don't see what is inside the transaction of a test, so these go without.
 */
beforeEach(fn () => DB::rollBack());
afterEach(fn () => DB::statement('TRUNCATE users, services, patients, complaints, audit_lines CASCADE'));

/** Nobody can save an appointment, but everyone still gets the locks that come before it. */
const SHUT = 'LOCK TABLE appointments IN SHARE MODE';

/**
 * Lets everyone do it at once, round after round. One more person does it first without finishing, so that all the
 * others wait, and then takes it back.
 *
 * @param  Closure(int, int): mixed  $do  gets the number of the person and of the round
 * @param  string|null  $hold  SQL that keeps something shut, which that one more person does instead
 * @return array<int, list<string>> per round, what each of them got: "saved", "taken" or the error
 */
function atOnce(int $many, int $rounds, Closure $do, ?string $hold = null): array
{
    // The other processes don't know the class that Pest makes of this file.
    $do = Closure::bind($do, null, Appointment::class);

    // PostgreSQL's own locks are the signals between the processes: 1 is "held", 2 is "done", and each is for one round.
    $signals = 'SELECT count(*) FROM pg_locks JOIN pg_database ON pg_database.oid = database WHERE datname = current_database() AND classid = ? AND objid = ?';

    $tasks = [static function () use ($many, $rounds, $do, $hold, $signals) {
        foreach (range(1, $rounds) as $round) {
            DB::beginTransaction();
            $hold ? DB::statement($hold) : $do($many, $round);
            DB::statement('SELECT pg_advisory_lock(1, ?)', [$round]);
            while (DB::scalar("SELECT count(*) FROM pg_stat_activity WHERE datname = current_database() AND wait_event_type = 'Lock'") + DB::scalar($signals, [2, $round]) < $many) {
                usleep(1000);
                // Inside a transaction PostgreSQL otherwise keeps giving the first answer.
                DB::statement('SELECT pg_stat_clear_snapshot()');
            }
            DB::rollBack();
            while (DB::scalar($signals, [2, $round]) < $many) {
                usleep(1000);
            }
        }
    }];

    foreach (range(0, $many - 1) as $person) {
        $tasks[] = static function () use ($person, $rounds, $do, $signals) {
            // Those who wait for each other are found at once instead of after a second.
            DB::statement("SET deadlock_timeout = '10ms'");
            $got = [];

            foreach (range(1, $rounds) as $round) {
                while (! DB::scalar($signals, [1, $round])) {
                    usleep(1000);
                }

                try {
                    $do($person, $round);
                    $got[] = 'saved';
                } catch (TimeTaken) {
                    $got[] = 'taken';
                } catch (Throwable $e) {
                    $got[] = $e->getMessage();
                }

                DB::statement('SELECT pg_advisory_lock_shared(2, ?)', [$round]);
            }

            // The signals of whoever leaves are gone, so everyone stays until the last one is done.
            DB::statement('SELECT pg_advisory_lock_shared(1, ?)', [$rounds]);

            return $got;
        };
    }

    return array_map(null, ...array_slice(Concurrency::driver('process')->run($tasks), 1));
}

test('of eight who book one time at the same moment, one has it and the others hear that it is taken', function () {
    [$service, $practitioner] = [Service::factory()->create()->id, practitioner()->id];

    $rounds = atOnce(8, 5, static fn (int $person, int $round) => app(BookAppointment::class)->handle(
        Service::findOrFail($service), User::findOrFail($practitioner), PracticeClock::utc('2027-01-11 09:00')->addDays($round), ['name' => "Example {$person}", 'locale' => 'en'],
    ));

    expect($rounds)->each(fn ($got) => $got->toEqualCanonicalizing(['saved', ...array_fill(0, 7, 'taken')]))
        ->and(Appointment::count())->toBe(5);
});

test('of eight who move to one time at the same moment, one has it and the others keep theirs', function () {
    $service = Service::factory()->create();
    $practitioner = practitioner();
    $visits = array_map(fn (int $hour) => Appointment::factory()->for($service)->for($practitioner, 'practitioner')->at(sprintf('2027-01-11 %02d:00', $hour))->create()->id, range(8, 16));

    $rounds = atOnce(8, 5, static fn (int $person, int $round) => app(MoveAppointment::class)->handle(
        Appointment::findOrFail($visits[$person]), PracticeClock::utc('2027-01-12 09:00')->addDays($round),
    ));

    expect($rounds)->each(fn ($got) => $got->toEqualCanonicalizing(['saved', ...array_fill(0, 7, 'taken')]));
});

test('two of the staff who give each other a visit of the same hour both hear that it is taken', function (string $hold) {
    $service = Service::factory()->create();
    $staff = User::factory()->count(2)->create()->modelKeys();
    $visits = array_map(fn (int $id) => Appointment::factory()->for($service)->at('2027-01-11 09:00')->create(['practitioner_id' => $id])->id, $staff);

    $rounds = atOnce(2, 30, static fn (int $person) => app(MoveAppointment::class)->handle(
        Appointment::findOrFail($visits[$person]), PracticeClock::utc('2027-01-11 09:00'), User::findOrFail($staff[1 - $person]),
    ), hold: $hold);

    expect($rounds)->each->toBe(['taken', 'taken']);
})->with([
    'after their locks' => SHUT,
    // Each then waits for the first one that they lock, so the order counts.
    'before their locks' => 'SELECT FROM users FOR NO KEY UPDATE',
]);

test('two of the staff who each book for the other at the same moment both succeed', function () {
    $service = Service::factory()->create()->id;
    $staff = User::factory()->count(2)->create()->modelKeys();

    $rounds = atOnce(2, 5, static function (int $person, int $round) use ($service, $staff) {
        // The audit log says who did it, and so points to the one that the other books for.
        Auth::onceUsingId($staff[$person]);
        app(BookAppointment::class)->handle(Service::findOrFail($service), User::findOrFail($staff[1 - $person]), PracticeClock::utc('2027-01-11 09:00')->addDays($round), ['name' => 'Example Person', 'locale' => 'en']);
    }, hold: 'LOCK TABLE audit_lines IN SHARE MODE');

    expect($rounds)->each->toBe(['saved', 'saved']);
});

test('what staff write down at a visit is saved, also while a colleague moves another one to its hour', function (string $what) {
    [$visit, $other] = Appointment::factory()->for(Service::factory())->for(practitioner(), 'practitioner')->count(2)
        ->sequence(['starts_at' => PracticeClock::utc('2027-01-11 09:00'), 'ends_at' => PracticeClock::utc('2027-01-11 09:30')], ['starts_at' => PracticeClock::utc('2027-01-11 14:00'), 'ends_at' => PracticeClock::utc('2027-01-11 14:30')])
        ->create()->modelKeys();
    $patients = Patient::factory()->count(2)->create()->modelKeys();
    $former = User::factory()->create()->id;

    $rounds = atOnce(2, 30, static fn (int $person, int $round) => match (true) {
        $person === 1 => app(MoveAppointment::class)->handle(Appointment::findOrFail($other), PracticeClock::utc('2027-01-11 09:00')),
        $what === 'attended' => Appointment::findOrFail($visit)->update(['status' => $round % 2 ? AppointmentStatus::Attended : AppointmentStatus::Missed]),
        // Read just before someone gave the visit to this practitioner.
        $what === 'attended, of a visit that was just given away' => Appointment::findOrFail($visit)->forceFill(['practitioner_id' => $former])->syncOriginal()
            ->update(['status' => $round % 2 ? AppointmentStatus::Attended : AppointmentStatus::Missed]),
        default => Appointment::findOrFail($visit)->linkTo(Patient::findOrFail($patients[$round % 2])),
    }, hold: SHUT);

    expect($rounds)->each->toBe(['saved', 'taken']);
})->with(['attended', 'attended, of a visit that was just given away', 'who came']);

test('what staff write down at a visit is saved, also while a colleague gives it away and another moves one to its hour', function () {
    $service = Service::factory()->create();
    [$giver, $receiver] = User::factory()->count(2)->create()->modelKeys();
    $visits = array_map(fn (int $round) => array_map(
        fn (int $id, string $time) => Appointment::factory()->for($service)->at("2027-01-{$round} {$time}")->create(['practitioner_id' => $id])->id,
        [$giver, $receiver], ['09:00', '14:00'],
    ), range(11, 30));

    $rounds = atOnce(3, 20, static function (int $person, int $round) use ($visits, $receiver) {
        [$visit, $other] = $visits[$round - 1];

        // Whoever gives it away has the locks before the other two come.
        while ($person !== 0 && ! DB::scalar("SELECT count(*) FROM pg_locks WHERE NOT granted AND relation = 'appointments'::regclass")) {
            usleep(1000);
        }

        $nine = PracticeClock::utc('2027-01-'.($round + 10).' 09:00');
        match ($person) {
            0 => app(MoveAppointment::class)->handle(Appointment::findOrFail($visit), $nine, User::findOrFail($receiver)),
            1 => Appointment::findOrFail($visit)->update(['status' => AppointmentStatus::Attended]),
            2 => app(MoveAppointment::class)->handle(Appointment::findOrFail($other), $nine),
        };
    }, hold: SHUT);

    expect($rounds)->each->toBe(['saved', 'saved', 'taken']);
});

test('a dossier is erased, also while a colleague moves one of its visits to the hour of another', function () {
    // Over already: with a visit that is still to come, nobody can erase it.
    $service = Service::factory()->create();
    $practitioner = practitioner();
    $patients = Patient::factory()->count(10)->create()->modelKeys();
    $visits = array_map(fn (string $patient, int $round) => array_map(
        fn (string $time) => Appointment::factory()->for($service)->for($practitioner, 'practitioner')->at("2026-01-{$round} {$time}")->create(['patient_id' => $patient])->id,
        ['09:00', '14:00'],
    )[1], $patients, range(11, 20));

    $rounds = atOnce(2, 10, static fn (int $person, int $round) => $person === 0
        ? app(EraseDossier::class)->handle(Patient::findOrFail($patients[$round - 1]), User::query()->sole())
        : app(MoveAppointment::class)->handle(Appointment::findOrFail($visits[$round - 1]), PracticeClock::utc('2026-01-'.($round + 10).' 09:00')),
        hold: SHUT);

    // Whether the other one hears that the time is taken, or that the visit is gone, depends on who was first.
    expect($rounds)->each(fn ($got) => $got->toBeIn([['saved', 'taken'], ['saved', 'No query results for model [App\Models\Scheduling\Appointment].']]))
        ->and(Patient::count() + Appointment::count())->toBe(0);
});

test('a dossier is erased whole, also while a colleague adds something to it', function (string $what) {
    $service = Service::factory()->create();
    $practitioner = practitioner();
    $complaint = Complaint::factory()->create()->id;
    $patients = Patient::factory()->count(10)->create()->modelKeys();
    $visits = array_map(fn (string $patient, int $round) => Appointment::factory()->for($service)->for($practitioner, 'practitioner')->at("2026-01-{$round} 09:00")->create(['patient_id' => $patient])->id, $patients, range(11, 20));
    $unlinked = array_map(fn (int $round) => Appointment::factory()->for($service)->for($practitioner, 'practitioner')->at("2026-01-{$round} 14:00")->create()->id, range(11, 20));

    $rounds = atOnce(2, 10, static function (int $person, int $round) use ($what, $patients, $visits, $unlinked, $complaint) {
        $patient = Patient::findOrFail($patients[$round - 1]);
        match (true) {
            $person === 0 => app(EraseDossier::class)->handle($patient, User::query()->sole()),
            $what === 'a visit' => Appointment::findOrFail($unlinked[$round - 1])->linkTo($patient),
            default => app(OpenEpisode::class)->handle($patient, ['complaint_id' => $complaint, 'opened_on' => '2026-01-11'],
                $what === 'an episode at a visit' ? Appointment::findOrFail($visits[$round - 1]) : null),
        };
    }, hold: 'LOCK TABLE audit_lines IN SHARE MODE');

    foreach ($rounds as $index => [$erased, $added]) {
        // Whoever adds it just too late hears that there is no such patient (23503), never that two wait for each other.
        expect($erased)->toBe('saved')->and($added)->toMatch('/^saved$|23503/');

        // After a restore the list is all we have, so it names a visit that was linked just in time too.
        $gone = [$visits[$index], ...($what === 'a visit' && $added === 'saved' ? [$unlinked[$index]] : [])];
        expect(Erasure::query()->where('patient_id', $patients[$index])->sole()->appointment_ids)->toEqualCanonicalizing($gone)
            ->and(Appointment::query()->whereKey($gone)->count())->toBe(0);
    }

    expect(Patient::count() + Episode::count())->toBe(0);
})->with(['an episode at a visit', 'an episode without a visit', 'a visit']);

test('a dossier is erased as it is at that moment, not as it was just before a colleague changed it', function (string $what, string $hold) {
    $service = Service::factory()->create();
    $serviceId = $service->id;
    $practitioner = practitioner();
    $patients = Patient::factory()->count(10)->create()->modelKeys();
    $other = Patient::factory()->create()->id;
    $visits = array_map(fn (string $patient, int $round) => Appointment::factory()->for($service)->for($practitioner, 'practitioner')->at("2026-01-{$round} 09:00")->create(['patient_id' => $patient])->id, $patients, range(11, 20));
    $soon = now()->addWeek()->startOfHour()->toImmutable();
    $unlinked = array_map(fn (int $round) => Appointment::factory()->for($service)->for($practitioner, 'practitioner')
        ->create(['starts_at' => $soon->addDays(20 + $round), 'ends_at' => $soon->addDays(20 + $round)->addMinutes(30)])->id, range(1, 10));

    $rounds = atOnce(2, 10, static function (int $person, int $round) use ($what, $serviceId, $patients, $other, $visits, $unlinked, $soon) {
        $patient = Patient::findOrFail($patients[$round - 1]);
        if ($person === 0) {
            return app(EraseDossier::class)->handle($patient, User::query()->sole());
        }

        // Whoever erases has begun, and waits.
        while (! DB::scalar("SELECT count(*) FROM pg_stat_activity WHERE datname = current_database() AND wait_event_type = 'Lock'")) {
            usleep(1000);
        }

        $visit = Appointment::findOrFail($visits[$round - 1]);
        match ($what) {
            'a new visit' => app(BookAppointment::class)->handle(Service::findOrFail($serviceId), User::query()->sole(), $soon->addDays($round), ['name' => 'Example Person', 'locale' => 'en', 'patient_id' => $patient->id]),
            'a coming visit that is linked' => Appointment::findOrFail($unlinked[$round - 1])->linkTo($patient),
            'a visit that is moved to a coming day' => app(MoveAppointment::class)->handle($visit, $soon->addDays($round)),
            'a visit that was of someone else' => $visit->linkTo(Patient::findOrFail($other)),
        };
    }, hold: $hold);

    expect($rounds)->each->toBe(['saved', 'saved'])
        ->and(Appointment::query()->whereKey($visits)->count())->toBe(10);

    if ($what === 'a visit that was of someone else') {
        expect(Patient::sole()->id)->toBe($other)->and(Erasure::query()->pluck('appointment_ids')->flatten()->all())->toBe([]);
    } else {
        // They still expect a visit, and would get no email that it is off.
        expect(Patient::count())->toBe(11)->and(Erasure::count())->toBe(0);
    }
})->with([
    ['a new visit', 'SELECT FROM patients FOR KEY SHARE'],
    ['a coming visit that is linked', 'SELECT FROM patients FOR KEY SHARE'],
    ['a visit that is moved to a coming day', 'SELECT FROM appointments FOR KEY SHARE'],
    ['a visit that was of someone else', 'SELECT FROM appointments FOR KEY SHARE'],
]);

test('whoever links a visit that was erased a moment before never hears that it worked', function (string $what) {
    $service = Service::factory()->create();
    $practitioner = practitioner();
    $patients = Patient::factory()->count(5)->create()->modelKeys();
    $other = Patient::factory()->create()->id;
    $visits = array_map(fn (string $patient, int $round) => Appointment::factory()->for($service)->for($practitioner, 'practitioner')->at("2026-01-{$round} 09:00")->create(['patient_id' => $patient])->id, $patients, range(11, 15));

    $rounds = atOnce(2, 5, static function (int $person, int $round) use ($what, $patients, $other, $visits) {
        if ($person === 0) {
            return app(EraseDossier::class)->handle(Patient::findOrFail($patients[$round - 1]), User::query()->sole());
        }

        // Whoever erases has all the locks, and waits.
        while (! DB::scalar("SELECT count(*) FROM pg_locks WHERE NOT granted AND relation = 'erasures'::regclass")) {
            usleep(1000);
        }

        $visit = Appointment::findOrFail($visits[$round - 1]);
        match ($what) {
            'to someone else' => $visit->linkTo(Patient::findOrFail($other)),
            'to a new patient' => app(AddPatient::class)->handle(['name' => 'Example Person', 'date_of_birth' => '1980-01-01', 'locale' => 'en'], $visit),
        };
    }, hold: 'LOCK TABLE erasures IN SHARE MODE');

    expect($rounds)->each(fn ($got) => $got->sequence(
        fn ($erased) => $erased->toBe('saved'),
        fn ($linked) => $linked->toContain('No query results for model [App\Models\Scheduling\Appointment]'),
    ));

    // And no new patient is left without the visit they were made for.
    expect(Appointment::count())->toBe(0)->and(Patient::sole()->id)->toBe($other);
})->with(['to someone else', 'to a new patient']);

test('of two who remove one episode at the same moment, one does and the other hears that it is gone', function () {
    User::factory()->create();
    $episodes = Episode::factory()->count(10)->create()->modelKeys();

    $rounds = atOnce(2, 10, static fn (int $person, int $round) => app(RemoveEpisode::class)->handle(
        Episode::findOrFail($episodes[$round - 1]), User::query()->sole(),
    ), hold: 'SELECT FROM episodes FOR KEY SHARE');

    expect($rounds)->each(fn ($got) => $got->toEqualCanonicalizing(['saved', 'No query results for model [App\Models\Dossier\Episode].']))
        ->and(Episode::count())->toBe(0)
        ->and(Erasure::query()->whereIn('episode_id', $episodes)->count())->toBe(10);
});

test('of two who remove or erase one patient at the same moment, one does and the other hears that it is gone', function (string $first, string $second) {
    User::factory()->create();
    $patients = Patient::factory()->count(10)->create()->modelKeys();

    $rounds = atOnce(2, 10, static fn (int $person, int $round) => app([$first, $second][$person])->handle(
        Patient::findOrFail($patients[$round - 1]), User::query()->sole(),
    ), hold: 'SELECT FROM patients FOR KEY SHARE');

    expect($rounds)->each(fn ($got) => $got->toEqualCanonicalizing(['saved', 'No query results for model [App\Models\Patients\Patient].']))
        ->and(Patient::count())->toBe(0)
        ->and(Erasure::query()->whereIn('patient_id', $patients)->count())->toBe(10);
})->with([
    'both remove' => [RemovePatient::class, RemovePatient::class],
    'one erases' => [EraseDossier::class, RemovePatient::class],
    'both erase' => [EraseDossier::class, EraseDossier::class],
]);
