<?php

use App\Models\Content\Specialty;
use App\Models\Scheduling\Service;

test('its page stands on its own: what it is, and what a first visit costs', function () {
    $service = Service::factory()->create(['name' => ['en' => 'First visit'], 'minutes' => 45, 'price' => 120]);
    Specialty::factory()->for($service)->create([
        'name' => ['en' => 'Back & neck'],
        'summary' => ['en' => 'We treat back pain.'],
        'body' => ['en' => "First paragraph.\n\nSecond one."],
    ]);

    $this->get('/en')->assertSee('What we treat')->assertSee(url('/en/specialties/back-and-neck'));

    $this->get('/en/specialties/back-and-neck')
        ->assertOk()
        ->assertSeeInOrder(['Back & neck', 'We treat back pain.', 'First visit', '45 min', '120.00', 'First paragraph.</p>', 'Second one.</p>', 'How it works'], escape: false);
});

test('one that is hidden has no page and is not on the home page', function () {
    $specialty = Specialty::factory()->unpublished()->create(['name' => ['en' => 'Not yet offered']]);

    $this->get("/en/specialties/{$specialty->slug}")->assertNotFound();
    $this->get('/en')->assertDontSee('Not yet offered')->assertDontSee('What we treat');
});

test('a service that was taken off the site is not shown here either', function () {
    $service = Service::factory()->unpublished()->create(['name' => ['en' => 'Old visit']]);
    $specialty = Specialty::factory()->for($service)->create();

    $this->get("/en/specialties/{$specialty->slug}")->assertOk()->assertDontSee('Old visit');
});

test('the language menu stays on the same specialty', function () {
    $specialty = Specialty::factory()->create(['name' => ['en' => 'Back & neck']]);

    $this->get("/nl/specialties/{$specialty->slug}")->assertSee(url('/en/specialties/back-and-neck'));
});
