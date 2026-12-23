<?php

use App\Models\Content\Text;
use App\Models\Scheduling\Service;
use App\Models\User;
use Illuminate\Support\Facades\File;

test('a visitor goes to the site in their own language', function (string $languages, string $url) {
    $this->get('/', ['Accept-Language' => $languages])->assertRedirect($url);
})->with([
    'Dutch' => ['nl-NL,nl;q=0.9,en;q=0.8', '/nl'],
    'a language we do not have' => ['fr', '/en'],
]);

test('the pictures that load with the page are light, because visitors come from an ad on a mobile connection', function () {
    preg_match_all('#(?:<img(?![^>]*loading="lazy")[^>]* src|<link rel="icon" href)="([^"]+)"#', $this->get('/en')->getContent(), $pictures);

    expect($pictures[1])->toContain('/favicon.ico', '/mark.webp', '/wordmark.webp');
    // With the font (48 KB), the styles and the page itself (20 together) that stays under the 100 KB of docs/design/site.md.
    expect(collect($pictures[1])->unique()->sum(fn (string $path) => File::size(public_path($path))))->toBeLessThan(32_000);
});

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

test('a browser that translates the page leaves the language menu alone', function () {
    $this->get('/pap')->assertSee('<nav aria-label="Idioma" class="ml-auto flex" translate="no">', escape: false);
});

test('reading the site leaves no cookie', function (string $url) {
    expect($this->get($url)->headers->getCookies())->toBe([]);
})->with(['/', '/en']);

test('until people can book here, Book opens WhatsApp with a neutral message, or calls when there is no number for it', function () {
    config(['practice.booking.open' => false]);

    Text::create(['key' => 'contact.phone', 'value' => ['en' => '+297 560 1234']]);
    $this->get('/en')->assertSee('href="tel:+2975601234"', escape: false)->assertDontSee('wa.me');

    Text::create(['key' => 'contact.whatsapp', 'value' => ['en' => '+297-730 0000']]);
    $this->get('/en')->assertSee('href="https://wa.me/2977300000?text=Hello%2C%20I%20would%20like%20to%20make%20an%20appointment."', escape: false);
});

test('what the practice has not filled in is not on the page', function () {
    config(['practice.booking.open' => false]);

    $this->get('/en')->assertDontSee('Book a session')->assertDontSee('Contact')->assertDontSee('tel:');

    Text::create(['key' => 'contact.address', 'value' => ['en' => 'Example Street 1']]);
    $this->get('/en')->assertSee('Contact')->assertSee('Example Street 1')->assertDontSee('Opening hours');
});

test('the opening hours are those of the week that staff made, in the notation of the language', function () {
    foreach ([[1, '08:00', '12:00'], [1, '13:00', '17:00'], [2, '08:00', '12:00'], [2, '13:00', '17:00'], [4, '08:00', '12:00'], [5, '08:00', '12:00']] as [$weekday, $from, $until]) {
        opened($weekday, $from, $until);
    }
    // Someone who left.
    opened(6, '09:00', '12:00', User::factory()->create(['is_active' => false]));

    // Without the characters that keep a range on one line.
    $page = fn (string $url) => str_replace(["\u{A0}", "\u{2060}"], [' ', ''], $this->get($url)->getContent());

    expect($page('/en'))->toContain("Monday – Tuesday: 8:00 AM–12:00 PM, 1:00 PM–5:00 PM\nThursday – Friday: 8:00 AM–12:00 PM<");
    expect($page('/nl'))->toContain("Maandag – dinsdag: 08:00–12:00, 13:00–17:00\nDonderdag – vrijdag: 08:00–12:00<");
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
