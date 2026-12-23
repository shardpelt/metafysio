<?php

use App\Models\Content\Specialty;
use App\Models\Content\Text;
use App\Models\Scheduling\Service;

/** @return array<string, mixed> */
function business(string $html): array
{
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $found);

    return json_decode($found[1], true, flags: JSON_THROW_ON_ERROR);
}

test('a shared link shows the picture, and the title and text of that page', function () {
    $specialty = Specialty::factory()->create(['name' => ['en' => 'Back & neck'], 'summary' => ['en' => 'For stiff mornings.']]);

    $this->get("/en/specialties/{$specialty->slug}?c=summer")
        ->assertSee('<meta property="og:title" content="Back &amp; neck · MetaFysio">', escape: false)
        ->assertSee('<meta property="og:description" content="For stiff mornings.">', escape: false)
        ->assertSee('<meta property="og:image" content="'.url('share.jpg').'">', escape: false);

    expect(public_path('share.jpg'))->toBeFile();
});

test('for search engines a page is the same with and without the code of a campaign', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/en?c=summer')->assertSee('<link rel="canonical" href="'.url('/en').'">', escape: false);
});

test('search engines read who we are, where, and when someone is there', function () {
    opened(1, '08:00', '12:00');
    opened(1, '13:00', '17:00');
    Text::create(['key' => 'contact.address', 'value' => ['en' => "Example Street 1\nOranjestad"]]);
    Text::create(['key' => 'home.introduction', 'value' => ['en' => '</script><b>bold</b>']]);

    $page = $this->get('/en')->assertDontSee('</script><b>', escape: false)->content();

    expect(business($page))
        ->toMatchArray(['@type' => 'Physiotherapy', 'description' => '</script><b>bold</b>', 'url' => url('/en')])
        ->not->toHaveKey('telephone')
        ->address->toBe(['@type' => 'PostalAddress', 'streetAddress' => 'Example Street 1, Oranjestad', 'addressCountry' => 'AW'])
        ->openingHoursSpecification->toBe([
            ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'Monday', 'opens' => '08:00', 'closes' => '12:00'],
            ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'Monday', 'opens' => '13:00', 'closes' => '17:00'],
        ]);
});

test('the site map has every page to find, in every language', function () {
    Service::factory()->create();
    $specialty = Specialty::factory()->create();
    $hidden = Specialty::factory()->create(['is_published' => false]);

    $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('sitemap.xml'));

    $map = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')
        ->assertDontSee($hidden->slug)->content();

    expect($map)->toContain(url('/en'), url("/pap/specialties/{$specialty->slug}"), url('/nl/book'))
        ->and(substr_count($map, '<loc>'))->toBe(9);

    config(['practice.booking.open' => false]);
    $this->get('/sitemap.xml')->assertDontSee('/book');
});
