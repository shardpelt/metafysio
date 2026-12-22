<?php

use App\Models\User;
use Database\Factories\UserFactory;
use PragmaRX\Google2FA\Google2FA;

test('a visitor is sent to the login page', function () {
    $this->get(route('practice.today'))->assertRedirect(route('login'));
});

test('an account without a second factor is sent to where it is set up', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('practice.today'))
        ->assertRedirect(route('security.edit'));
});

test('a password and a code open the practice', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));
    $this->post(route('two-factor.login.store'), ['code' => app(Google2FA::class)->getCurrentOtp(UserFactory::TWO_FACTOR_SECRET)])
        ->assertRedirect(route('practice.today'));

    $this->get(route('practice.today'))->assertOk();
});
