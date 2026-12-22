<?php

use App\Models\Content\Specialty;
use App\Models\Content\Text;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

test('an address that is not there says so in its own language, with the way back and the phone number', function () {
    Text::create(['key' => 'contact.phone', 'value' => ['en' => '+297 560 1234']]);

    $page = $this->get('/nl/bestaat-niet')
        ->assertNotFound()
        ->assertSee('<html lang="nl">', escape: false)
        ->assertSee('Deze pagina bestaat niet')
        ->assertSee('href="'.url('/nl').'"', escape: false)
        ->assertSee(url('/nl/book'))
        ->assertSee('+297 560 1234');

    expect($page->headers->getCookies())->toBe([]);
});

test('without a language in the address it is the one of the visitor', function () {
    $this->get('/nothing', ['Accept-Language' => 'nl-NL,nl;q=0.9'])->assertNotFound()->assertSee('Deze pagina bestaat niet');
    $this->get('/nothing', ['Accept-Language' => 'fr'])->assertNotFound()->assertSee('This page does not exist');
});

test('the page of an ad whose specialty was hidden sends people on', function () {
    $specialty = Specialty::factory()->unpublished()->create();

    $this->get("/en/specialties/{$specialty->slug}")->assertNotFound()->assertSee('This page does not exist')->assertSee(url('/en/book'));
});

test('every error has words of its own, and never the message of the code', function (int $status, string $words) {
    Route::get('/en/broken', fn () => abort($status, 'Internal details'));

    $this->get('/en/broken')->assertStatus($status)->assertSee($words)->assertDontSee('Internal details');
})->with([
    'a link that expired' => [403, 'This link no longer works'],
    'a wrong method' => [405, 'This page does not exist'],
    'a form that was open too long' => [419, 'This page was open for too long'],
    'too often' => [429, 'Too many tries'],
    'our mistake' => [500, 'Something went wrong here'],
    'a server that does not answer' => [504, 'Something went wrong here'],
    'maintenance' => [503, 'We are working on the site'],
]);

test('a form that failed sends nobody to an address that is only for sending it', function () {
    Route::post('/en/broken', fn () => abort(500));

    $this->post('/en/broken')->assertStatus(500)->assertDontSee('Try again')->assertSee('href="'.url('/en').'"', escape: false);
});

test('it also works when the database is what broke', function () {
    config(['app.debug' => false]);
    Schema::drop('texts');

    $this->get('/en')->assertStatus(500)->assertSee('Something went wrong here')->assertSee('href="'.url('/en').'"', escape: false);
});

test('staff go back to the practice', function () {
    $this->actingAs(User::factory()->create())->get('/practice/nothing')
        ->assertNotFound()
        ->assertSee('href="'.url('/practice').'"', escape: false)
        ->assertDontSee('Book a session');
});
