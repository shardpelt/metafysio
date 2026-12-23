<?php

use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAsStaff();
    $this->get(route('practice.today'))->assertOk();
});

test('a tablet that nobody touched for ten minutes asks for the password, and then goes on', function () {
    $this->travel(10)->minutes();

    $this->get(route('practice.calendar'))->assertRedirect(route('password.confirm'));
    $this->get(route('practice.today'))->assertRedirect(route('password.confirm'));
    // The settings, and the codes that replace the second factor.
    $this->get(route('profile.edit'))->assertRedirect(route('password.confirm'));
    $this->get(route('two-factor.recovery-codes'))->assertRedirect(route('password.confirm'));

    $this->post(route('password.confirm.store'), ['password' => 'wrong'])->assertSessionHasErrors('password');
    $this->get(route('practice.calendar'))->assertRedirect(route('password.confirm'));

    $this->post(route('password.confirm.store'), ['password' => 'password'])->assertRedirect(route('practice.calendar'));
    $this->get(route('practice.calendar'))->assertOk();
});

test('it stays open while someone uses it, also when they only type', function () {
    foreach (range(1, 3) as $time) {
        $this->travel(9)->minutes();
        $this->post(route('still-here'))->assertNoContent();
    }

    $this->get(route('practice.today'))->assertOk();
});

test('a page that is open hears that it is locked and stays, so nothing that was typed is lost', function () {
    $this->travel(10)->minutes();

    $this->post(route('practice.time-off.store'), [], ['X-Inertia' => 'true'])->assertStatus(423);
    $this->postJson(route('still-here'))->assertStatus(423);
});

test('someone else can log out of a locked tablet', function () {
    $this->travel(10)->minutes();

    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('the back button shows nothing of before, after logging out or locking', function () {
    $this->get(route('practice.today'))
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertInertia(fn (Assert $page) => expect($page->toArray())->toHaveKey('encryptHistory', true));

    $this->travel(10)->minutes();
    $this->get(route('practice.today'));
    $this->get(route('password.confirm'))
        ->assertInertia(fn (Assert $page) => expect($page->toArray())->toHaveKey('clearHistory', true));

    $this->post(route('logout'));
    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => expect($page->toArray())->toHaveKey('clearHistory', true));
});
