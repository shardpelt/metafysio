<?php

use App\Models\User;
use Database\Factories\UserFactory;
use PragmaRX\Google2FA\Google2FA;

test('a password and a code open the practice', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));
    $this->post(route('two-factor.login.store'), ['code' => app(Google2FA::class)->getCurrentOtp(UserFactory::TWO_FACTOR_SECRET)])
        ->assertRedirect(route('practice.today'));

    $this->get(route('practice.today'))->assertOk();
});
