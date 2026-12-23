<?php

use App\Mail\PasswordLink;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

test('reset password link screen can be rendered', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
});

test('reset password link can be requested', function () {
    Mail::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    // Not while they wait: that takes longer than for an address without a login. Encrypted, because the token is a key.
    Mail::assertQueued(fn (PasswordLink $mail) => $mail->staff->is($user) && $mail instanceof ShouldBeEncrypted);
});

test('reset password screen can be rendered', function () {
    Mail::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Mail::assertQueued(function (PasswordLink $mail) {
        $response = $this->get(route('password.reset', $mail->token));

        $response->assertOk();

        return true;
    });
});

test('password can be reset with valid token', function () {
    Mail::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Mail::assertQueued(function (PasswordLink $mail) use ($user) {
        $response = $this->post(route('password.update'), [
            'token' => $mail->token,
            'email' => $user->email,
            'password' => 'another password',
            'password_confirmation' => 'another password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });

    expect(Hash::check('another password', $user->refresh()->password))->toBeTrue();
});

test('password cannot be reset with invalid token', function () {
    $user = User::factory()->create();

    $response = $this->post(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);

    $response->assertSessionHasErrors('email');
});

test('the email goes to that login, with a link that opens the page', function () {
    $user = User::factory()->create(['email' => 'staff@example.com']);
    $mail = new PasswordLink($user, 'the-token');

    $mail->assertTo('staff@example.com');
    $mail->assertSeeInHtml(route('password.reset', ['token' => 'the-token', 'email' => 'staff@example.com']));
});

test('the page to choose a new password doesn’t tell who has a login', function () {
    $user = User::factory()->create();
    Password::createToken($user);
    $answer = function (string $email) {
        $this->post(route('password.update'), ['token' => 'x', 'email' => $email, 'password' => 'another password', 'password_confirmation' => 'another password'])
            ->assertSessionHasErrors('email');

        return session('errors');
    };

    expect($answer($user->email))->toEqual($answer('nobody@example.com'));
});

test('a token that is no text gets the same answer for everyone too', function (array $fields, array $files) {
    $user = User::factory()->create();
    Password::createToken($user);
    $answer = fn (string $email) => $this->call('POST', route('password.update'), [...$fields, 'email' => $email, 'password' => 'another password', 'password_confirmation' => 'another password'], files: $files, server: ['HTTP_ACCEPT' => 'application/json'])
        ->assertUnprocessable()->json();

    expect($answer($user->email))->toBe($answer('nobody@example.com'));
})->with([
    'a list' => [['token' => ['x']], []],
    'a list of files' => [[], ['token' => [UploadedFile::fake()->create('x.txt')]]],
]);

test('no answer about a login is faster than comparing a password, so the time doesn’t tell who has one', function () {
    $hash = password_hash('password', PASSWORD_BCRYPT, ['cost' => 12]);
    $started = hrtime(true);
    password_verify('wrong', $hash);

    expect(config('auth.timebox_duration'))->toBeGreaterThan((hrtime(true) - $started) / 1000);
});
