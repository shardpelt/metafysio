<?php

use App\Models\Scheduling\Service;

test('a visitor goes to the site in their own language', function (string $languages, string $url) {
    $this->get('/', ['Accept-Language' => $languages])->assertRedirect($url);
})->with([
    'Dutch' => ['nl-NL,nl;q=0.9,en;q=0.8', '/nl'],
    'a language we do not have' => ['fr', '/en'],
]);

test('the site has only the languages of the practice', function () {
    $this->get('/fr')->assertNotFound();
});

test('the page is in the language of its address and links to the other one', function () {
    $this->get('/nl')
        ->assertOk()
        ->assertSee('<html lang="nl">', escape: false)
        ->assertSee('Fysiotherapie op Aruba')
        ->assertSee(url('/en'));
});

test('reading the site leaves no cookie', function (string $url) {
    expect($this->get($url)->headers->getCookies())->toBe([]);
})->with(['/', '/en']);

test('published services are listed, with a price in the local notation', function () {
    Service::factory()->create(['name' => ['en' => 'First visit', 'nl' => 'Eerste afspraak'], 'minutes' => 45, 'price' => 120.5]);
    Service::factory()->unpublished()->create(['name' => ['en' => 'Not yet offered']]);

    $this->get('/en')->assertSee('First visit')->assertSee('45 min')->assertSee('120.50')->assertDontSee('Not yet offered');
    $this->get('/nl')->assertSee('Eerste afspraak')->assertSee('120,50');
});

test('a service without a price shows none', function () {
    Service::factory()->create(['price' => null]);

    $this->get('/en')->assertOk()->assertDontSee('AWG');
});

test('search engines stay out until the site is live', function () {
    $this->get('/en')->assertSee('noindex');

    app()->detectEnvironment(fn () => 'production');

    $this->get('/en')->assertDontSee('noindex');
});
