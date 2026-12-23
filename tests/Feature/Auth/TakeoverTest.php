<?php

/*
 * Ways to get in, or to stay in, that someone with bad intentions would try. Each was tried on the app first.
 */

use App\Enums\StaffRole;
use App\Models\Patients\Patient;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** The next request of the same browser: what the guard found is forgotten, the session stays. */
function laterOn(array $session = []): void
{
    Auth::forgetGuards();
    test()->withSession($session);
}

test('nobody stays logged in through a cookie, which would skip the second factor and the lock', function () {
    $user = User::factory()->create();
    $cookie = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password', 'remember' => 'on'])
        ->getCookie(Auth::guard('web')->getRecallerName());

    $this->flushSession();
    laterOn();

    $this->withCookie($cookie->getName(), $cookie->getValue())->get(route('profile.edit'))->assertRedirect(route('login'));
});

test('a new password ends what was open elsewhere, and not here', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->withSession([Auth::guard('web')->getName() => $user->id])->get(route('practice.today'))->assertOk();
    $elsewhere = session()->all();

    $this->put(route('user-password.update'), ['current_password' => 'password', 'password' => 'another password', 'password_confirmation' => 'another password'])
        ->assertSessionHasNoErrors();
    laterOn();
    $this->get(route('practice.today'))->assertOk();

    $this->flushSession();
    laterOn($elsewhere);
    $this->get(route('practice.today'))->assertRedirect(route('login'));
});

test('what decides who gets in, or can’t be undone, asks for the password again, also on a tablet that is open', function (string $method, string $route) {
    $colleague = User::factory()->create(['role' => StaffRole::Practitioner]);
    $parameters = match (true) {
        str_contains($route, 'staff.edit'), str_contains($route, 'staff.update') => $colleague,
        str_contains($route, 'erasure') => Patient::factory()->create(),
        default => [],
    };

    $this->actingAsStaff()
        ->withSession(['auth.password_confirmed_at' => now()->subMinutes(6)->unix(), 'seen_at' => now()->unix()])
        ->call($method, route($route, $parameters), ['name' => 'Evil', 'email' => 'evil@example.com', 'role' => 'lead'])
        ->assertRedirect(route('password.confirm'));

    expect(User::query()->where('email', 'evil@example.com')->exists())->toBeFalse();
})->with([
    ['GET', 'profile.edit'], ['PATCH', 'profile.update'], ['GET', 'security.edit'],
    ['POST', 'two-factor.enable'], ['DELETE', 'two-factor.disable'], ['GET', 'two-factor.recovery-codes'], ['GET', 'two-factor.secret-key'],
    ['GET', 'passkey.registration-options'], ['POST', 'passkey.store'],
    ['GET', 'practice.staff.create'], ['POST', 'practice.staff.store'], ['GET', 'practice.staff.edit'], ['PUT', 'practice.staff.update'],
    ['GET', 'practice.patients.erasure.create'], ['POST', 'practice.patients.erasure.store'],
]);

test('nobody gives themselves another role on their own page', function () {
    $user = User::factory()->create(['role' => StaffRole::Practitioner]);

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => now()->unix()])
        ->patch(route('profile.update'), ['name' => $user->name, 'email' => $user->email, 'role' => 'lead', 'is_active' => 'on', 'password' => 'another password'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->role)->toBe(StaffRole::Practitioner)
        ->and(Auth::validate(['email' => $user->email, 'password' => 'password']))->toBeTrue();
});

test('the live site answers only to its own name, so the link in an email never goes to someone else’s', function () {
    app()->detectEnvironment(fn () => 'production');
    $ours = route('password.request');

    $this->get($ours)->assertOk();
    $this->get('http://evil.example/forgot-password')->assertBadRequest();
    // A name in front of ours is someone else's too, once an old one points to a server that we gave up.
    $this->get('http://old.'.parse_url($ours, PHP_URL_HOST).'/forgot-password')->assertBadRequest();
});

test('the page for a forgotten password doesn’t tell who has a login', function () {
    Mail::fake();
    $user = User::factory()->create();
    $answer = fn (string $email) => $this->post(route('password.email'), ['email' => $email])->assertSessionHasNoErrors()->getSession()->get('status');

    $known = $answer($user->email);

    expect($known)->not->toBeEmpty()
        ->and($answer('nobody@example.com'))->toBe($known)
        // A second one within a minute isn't sent.
        ->and($answer($user->email))->toBe($known);
});

test('who has a password can’t keep on guessing the code', function () {
    $user = User::factory()->withTwoFactor()->create();
    $guess = fn () => $this->withSession(['login.id' => $user->id])->post(route('two-factor.login.store'), ['code' => '000000'])->getStatusCode();

    $guesses = 0;
    foreach (range(1, 30) as $minute) {
        while ($guess() !== 429) {
            $guesses++;
        }
        $this->travel(61)->seconds();
    }

    expect($guesses)->toBe(20);
});

test('five passwords a minute is the most for a login, also with other capitals, and over IPv6, where one line has endless addresses', function () {
    $user = User::factory()->create();
    $guess = fn (int $i) => $this->withServerVariables(['REMOTE_ADDR' => "2001:db8:0:{$i}::1"])
        ->post(route('login.store'), ['email' => $i % 2 ? $user->email : Str::upper($user->email), 'password' => 'wrong']);

    foreach (range(1, 5) as $i) {
        $guess($i)->assertSessionHasErrors('email');
    }
    $guess(6)->assertTooManyRequests();
});

test('twenty logins a minute is the most from one line, whatever the address, so nobody keeps the whole site busy', function () {
    $try = fn (string $line, int $i) => $this->withServerVariables(['REMOTE_ADDR' => $line])
        ->post(route('login.store'), ['email' => "person{$i}@example.com", 'password' => 'wrong']);

    foreach (range(1, 20) as $i) {
        $try("2001:db8:0:{$i}::1", $i)->assertSessionHasErrors('email');
    }
    $try('2001:db8:0:21::1', 21)->assertTooManyRequests();
    $try('2001:db8:1::1', 22)->assertSessionHasErrors('email');

    $this->travel(61)->seconds();
    $try('2001:db8:0:23::1', 23)->assertSessionHasErrors('email');
});

test('ten tries a minute is the most for a passkey, from one line', function () {
    $try = fn (int $i) => $this->withServerVariables(['REMOTE_ADDR' => "2001:db8:0:{$i}::1"])
        ->postJson(route('passkey.login'), ['credential' => ['id' => 'a passkey']]);

    foreach (range(1, 10) as $i) {
        $try($i)->assertUnprocessable();
    }
    $try(11)->assertTooManyRequests();
});

test('five a minute is the most for each page about a forgotten password, from one line, whatever the address', function (string $page) {
    // No email address, so it is refused, but it counts.
    $ask = fn (string $line, int $i) => $this->withServerVariables(['REMOTE_ADDR' => $line])->post(route($page), ['email' => "person{$i}"]);

    foreach (range(1, 5) as $i) {
        $ask("2001:db8:0:{$i}::1", $i)->assertSessionHasErrors('email');
    }
    $ask('2001:db8:0:6::1', 6)->assertTooManyRequests();
    $ask('2001:db8:1::1', 7)->assertSessionHasErrors('email');

    // Looking at a page is no try, and logging in has a limit of its own.
    $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:0:6::1']);
    $this->get(route('password.request'))->assertOk();
    $this->post(route('login.store'), ['email' => 'person@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');

    $this->travel(61)->seconds();
    $ask('2001:db8:0:6::1', 8)->assertSessionHasErrors('email');
})->with(['password.email', 'password.update']);

test('the live site takes no weak password', function (string $password, bool $isTaken) {
    app()->detectEnvironment(fn () => 'production');
    // The service that knows leaked passwords gets the start of a hash, and answers with the rest of those that begin like it.
    Http::fake(['api.pwnedpasswords.com/*' => Http::response(Str::substr(Str::upper(sha1('It has leaked, 1 time')), 5).':3')]);

    expect(Validator::make(['password' => $password], ['password' => Password::defaults()])->passes())->toBe($isTaken);
})->with([
    'eleven characters' => ['Too-short 1', false],
    'no capital' => ['no capital in it, 1', false],
    'no digit' => ['No digit in it!', false],
    'only letters and digits' => ['OnlyLettersAnd1', false],
    'one that leaked elsewhere' => ['It has leaked, 1 time', false],
    'a good one' => ['All of it, 1 time', true],
]);

test('a list where one text belongs is refused, and is no error', function () {
    $this->post(route('login.store'), ['email' => ['x'], 'password' => 'y'])->assertSessionHasErrors('email');
    $this->postJson(route('passkey.login'), ['credential' => ['id' => ['x']]])->assertUnprocessable();
});
