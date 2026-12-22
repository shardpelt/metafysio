<?php

use App\Models\Content\Text;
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

test('Book opens WhatsApp with a neutral message, or calls when there is no number for it', function () {
    Text::create(['key' => 'contact.phone', 'value' => ['en' => '+297 560 1234']]);
    $this->get('/en')->assertSee('href="tel:+2975601234"', escape: false)->assertDontSee('wa.me');

    Text::create(['key' => 'contact.whatsapp', 'value' => ['en' => '+297-730 0000']]);
    $this->get('/en')->assertSee('href="https://wa.me/2977300000?text=Hello%2C%20I%20would%20like%20to%20make%20an%20appointment."', escape: false);
});

test('what the practice has not filled in is not on the page', function () {
    $this->get('/en')->assertDontSee('Book a session')->assertDontSee('Contact')->assertDontSee('tel:');

    Text::create(['key' => 'contact.address', 'value' => ['en' => 'Example Street 1']]);
    $this->get('/en')->assertSee('Contact')->assertSee('Example Street 1')->assertDontSee('Opening hours');
});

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
