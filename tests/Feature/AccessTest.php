<?php

use App\Enums\StaffRole;
use App\Models\Contact\Message;
use App\Models\Content\Specialty;
use App\Models\Dossier\Complaint;
use App\Models\Dossier\Episode;
use App\Models\Intake\Questionnaire;
use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\ExtraHours;
use App\Models\Scheduling\TimeOff;
use App\Models\User;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route as Routes;
use Illuminate\Testing\TestResponse;
use Laravel\Passkeys\Passkey;
use Symfony\Component\HttpFoundation\Response;

/**
 * Who may use each address of the practice side. A new address isn't in here until someone thought about who that is.
 *
 * @return array<string, list<StaffRole>>
 */
function whoMayUse(): array
{
    return [
        ...array_fill_keys([
            'practice.appointments.create', 'practice.appointments.store', 'practice.appointments.show', 'practice.appointments.edit', 'practice.appointments.update',
            'practice.appointments.episode.update', 'practice.appointments.patient.edit', 'practice.appointments.patient.update', 'practice.appointments.status.update',
            'practice.calendar',
            'practice.episodes.show', 'practice.episodes.edit', 'practice.episodes.update', 'practice.episodes.destroy',
            'practice.extra-hours.store', 'practice.extra-hours.destroy', 'practice.hours.edit', 'practice.hours.update', 'practice.time-off.store', 'practice.time-off.destroy',
            'practice.messages.index', 'practice.messages.destroy',
            'practice.patients.index', 'practice.patients.create', 'practice.patients.store', 'practice.patients.show', 'practice.patients.edit', 'practice.patients.update', 'practice.patients.destroy',
            'practice.patients.episodes.create', 'practice.patients.episodes.store', 'practice.patients.export', 'practice.patients.search',
        ], [StaffRole::Lead, StaffRole::Practitioner]),

        ...array_fill_keys([
            'practice.campaigns.index',
            'practice.complaints.index', 'practice.complaints.create', 'practice.complaints.store', 'practice.complaints.edit', 'practice.complaints.update',
            'practice.questionnaires.index', 'practice.questionnaires.create', 'practice.questionnaires.store', 'practice.questionnaires.edit', 'practice.questionnaires.update',
            'practice.services.index', 'practice.services.create', 'practice.services.store', 'practice.services.edit', 'practice.services.update',
            'practice.specialties.index', 'practice.specialties.create', 'practice.specialties.store', 'practice.specialties.edit', 'practice.specialties.update',
            'practice.texts.index', 'practice.texts.edit', 'practice.texts.update',
        ], [StaffRole::Lead, StaffRole::Owner]),

        ...array_fill_keys([
            'practice.audit.index',
            'practice.patients.erasure.create', 'practice.patients.erasure.store',
            'practice.staff.index', 'practice.staff.create', 'practice.staff.store', 'practice.staff.edit', 'practice.staff.update',
        ], [StaffRole::Lead]),

        'practice.today' => StaffRole::cases(),
    ];
}

/**
 * Asks for every address behind the login, with things that exist. Each time as the next request of a browser: only
 * the number of the login is in the session. What a request changes is undone before the next one.
 *
 * @param  array<string, mixed>  $session
 * @return Collection<string, TestResponse<Response>> by the name of the address
 */
function knockOnEveryDoor(?User $user, array $session = []): Collection
{
    Mail::fake();
    $colleague = User::factory()->create(['role' => StaffRole::Practitioner]);
    // Hours are your own: docs/ARCHITECTURE.md, "Security, as built".
    $own = ['practitioner_id' => ($user ?? $colleague)->id];
    $appointment = Appointment::factory()->for($colleague, 'practitioner')->for(Patient::factory())->create();
    $things = [
        'appointment' => $appointment,
        'complaint' => Complaint::factory()->create(),
        'episode' => Episode::factory()->for($appointment->patient)->create(),
        'extraHours' => ExtraHours::create([...$own, 'date' => '2027-01-11', 'opens_at' => '08:00', 'closes_at' => '10:00']),
        'group' => 'home',
        'message' => Message::factory()->create(),
        'passkey' => Passkey::forceCreate(['user_id' => $colleague->id, 'name' => 'Tablet', 'credential_id' => 'made-up', 'credential' => []]),
        'patient' => $appointment->patient,
        'questionnaire' => Questionnaire::factory()->create(),
        'service' => $appointment->service,
        'specialty' => Specialty::factory()->create(),
        'staff' => $colleague,
        'time_off' => TimeOff::create([...$own, 'starts_at' => '2027-01-11 12:00', 'ends_at' => '2027-01-12 12:00']),
    ];

    return collect(Routes::getRoutes()->getRoutesByName())
        ->filter(fn (Route $route) => array_intersect($route->gatherMiddleware(), ['auth', 'auth:web']) !== [])
        ->map(function (Route $route, string $name) use ($user, $session, $things) {
            Auth::forgetGuards();
            DB::beginTransaction();
            $response = test()->flushSession()->withSession([Auth::guard('web')->getName() => $user?->id, ...$session])
                ->call($route->methods()[0], route($name, array_intersect_key($things, array_flip($route->parameterNames()))));
            DB::rollBack();

            return $response;
        });
}

test('a role opens its own addresses and no others', function (StaffRole $role) {
    $doors = knockOnEveryDoor(User::factory()->withTwoFactor()->create(['role' => $role]), ['auth.password_confirmed_at' => now()->unix()])
        ->filter(fn (TestResponse $response, string $name) => str_starts_with($name, 'practice.'));

    expect($doors->keys()->sort()->values()->all())->toBe(collect(whoMayUse())->keys()->sort()->values()->all());

    foreach ($doors as $name => $response) {
        $inside = ! in_array($response->headers->get('Location'), [route('login'), route('password.confirm'), route('security.edit')], true);

        expect([$response->getStatusCode() === 403 ? 'refused' : $response->getStatusCode(), $inside])
            ->toBeIn(in_array($role, whoMayUse()[$name], true) ? [[200, true], [302, true], [409, true]] : [['refused', true]], $name);
    }
})->with(StaffRole::cases());

test('without a login, or with one that was switched off, every address leads to the login page', function (Closure $user) {
    foreach (knockOnEveryDoor($user()) as $name => $response) {
        expect($response->headers->get('Location'))->toBe(route('login'), $name);
    }
})->with([
    'nobody' => [fn () => null],
    'switched off' => [fn () => User::factory()->withTwoFactor()->create(['is_active' => false])],
]);

test('without a second factor nothing of the practice opens', function () {
    foreach (knockOnEveryDoor(User::factory()->create()) as $name => $response) {
        if (str_starts_with($name, 'practice.')) {
            expect($response->headers->get('Location'))->toBe(route('security.edit'), $name);
        }
    }
});

test('a tablet that is locked opens nothing but the lock', function () {
    foreach (knockOnEveryDoor(User::factory()->withTwoFactor()->create(), ['seen_at' => now()->subMinutes(10)->unix()]) as $name => $response) {
        if (! in_array($name, ['logout', 'passkey.confirm', 'passkey.confirm-options', 'password.confirm', 'password.confirm.store'], true)) {
            expect($response->headers->get('Location'))->toBe(route('password.confirm'), $name);
        }
    }
});
