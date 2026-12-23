<?php

use App\Enums\StaffRole;
use App\Mail\StaffWelcome;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

test('a role opens its own pages and no others', function (StaffRole $role, array $open) {
    $this->actingAsStaff($role);

    foreach (['calendar', 'messages.index', 'hours.edit', 'texts.index', 'services.index', 'campaigns.index', 'staff.index'] as $page) {
        $this->get(route("practice.{$page}"))->assertStatus(in_array($page, $open) ? 200 : 403);
    }
})->with([
    'the main practitioner' => [StaffRole::Lead, ['calendar', 'messages.index', 'hours.edit', 'texts.index', 'services.index', 'campaigns.index', 'staff.index']],
    'a practitioner' => [StaffRole::Practitioner, ['calendar', 'messages.index', 'hours.edit']],
    'who maintains the app' => [StaffRole::Owner, ['texts.index', 'services.index', 'campaigns.index']],
]);

test('the practice starts at today, or at the texts for who may not see patients', function () {
    $this->actingAsStaff(StaffRole::Practitioner)->get(route('practice.today'))
        ->assertInertia(fn (Assert $page) => $page->component('practice/Today')->where('auth.can', ['patients' => true, 'site' => false, 'staff' => false]));

    $this->actingAsStaff(StaffRole::Owner)->get(route('practice.today'))->assertRedirect(route('practice.texts.index'));
});

test('the main practitioner adds someone, who gets an email and chooses a password', function () {
    Mail::fake();
    [$does] = Service::factory()->count(2)->create();

    $this->actingAsStaff()->post(route('practice.staff.store'), [
        'name' => 'New Colleague', 'email' => 'Colleague@example.com', 'role' => 'practitioner', 'is_active' => 'on', 'services' => [$does->id],
    ])->assertRedirect(route('practice.staff.index'));

    $colleague = User::query()->firstWhere('email', 'colleague@example.com');

    expect($colleague)->role->toBe(StaffRole::Practitioner)->is_active->toBeTrue()
        ->and($colleague->services()->pluck('services.id')->all())->toBe([$does->id]);
    Mail::assertQueued(fn (StaffWelcome $mail) => $mail->staff->is($colleague));
    expect(new StaffWelcome($colleague)->render())->toContain(route('password.request'));

    $this->get(route('practice.staff.index'))->assertInertia(fn (Assert $page) => $page
        ->has('staff', 2)->where('staff.1.name', 'New Colleague')->where('staff.1.is_ready', false)->missing('staff.1.password'));
});

test('a mistake is refused', function (array $change, string $field) {
    $this->actingAsStaff();
    User::factory()->create(['email' => 'taken@example.com']);

    $this->post(route('practice.staff.store'), ['name' => 'New Colleague', 'email' => 'colleague@example.com', 'role' => 'practitioner', ...$change])
        ->assertSessionHasErrors($field);
})->with([
    'an address that has a login already' => [['email' => 'Taken@example.com'], 'email'],
    'a role we do not have' => [['role' => 'admin'], 'role'],
    'no role' => [['role' => ''], 'role'],
]);

test('whoever is switched off is out at once, and cannot come back', function () {
    $colleague = User::factory()->withTwoFactor()->create(['role' => StaffRole::Practitioner]);
    $this->post(route('login.store'), ['email' => $colleague->email, 'password' => 'password'])->assertRedirect(route('two-factor.login'));
    $this->actingAs($colleague)->get(route('practice.today'))->assertOk();

    // Without is_active: what a browser sends for a checkbox that is off.
    $this->actingAsStaff()->put(route('practice.staff.update', $colleague), ['name' => $colleague->name, 'email' => $colleague->email, 'role' => 'practitioner'])
        ->assertRedirect(route('practice.staff.index'));

    // As the next request of their tablet: only the number of the login is in the session.
    $this->app['auth']->forgetGuards();
    $this->withSession([$this->app['auth']->guard('web')->getName() => $colleague->id])->get(route('practice.today'))->assertRedirect(route('login'));
    $this->post(route('login.store'), ['email' => $colleague->email, 'password' => 'password'])->assertSessionHasErrors('email');

    Notification::fake();
    $this->post(route('password.email'), ['email' => $colleague->email]);
    Notification::assertNotSentTo($colleague, ResetPassword::class);
});

test('nobody changes their own role or switches themselves off', function () {
    $lead = User::factory()->withTwoFactor()->create();

    $this->actingAs($lead)->put(route('practice.staff.update', $lead), ['name' => 'New Name', 'email' => $lead->email, 'role' => 'practitioner'])
        ->assertSessionHasNoErrors();

    expect($lead->refresh())->name->toBe('New Name')->role->toBe(StaffRole::Lead)->is_active->toBeTrue();
});

test('what is still booked with someone who leaves is on their page, to give to someone else', function () {
    $this->actingAsStaff();
    $colleague = User::factory()->create(['role' => StaffRole::Practitioner]);
    $appointment = Appointment::factory()->for($colleague, 'practitioner')->at(now()->addWeek()->toDateTimeString())->create();

    $this->get(route('practice.staff.edit', $colleague))->assertInertia(fn (Assert $page) => $page->has('leftBehind', 0));
    $this->put(route('practice.staff.update', $colleague), ['name' => $colleague->name, 'email' => $colleague->email, 'role' => 'practitioner'])
        ->assertRedirect(route('practice.staff.edit', $colleague));

    $this->get(route('practice.staff.edit', $colleague))->assertInertia(fn (Assert $page) => $page->has('leftBehind', 1)->where('leftBehind.0.id', $appointment->id));
});
