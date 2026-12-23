<?php

use App\Models\Scheduling\OpeningHour;
use App\Support\PracticeClock;

test('the site is there in the Papiamento of Aruba', function () {
    OpeningHour::create(['weekday' => 3, 'opens_at' => '08:00', 'closes_at' => '17:00']);

    $this->get('/pap')->assertOk()
        ->assertSee('<html lang="pap">', escape: false)
        ->assertSee('Traha un cita')
        ->assertSee('Diaranson: 08:00');
});

test('the days and months are those of Aruba, in the right order', function () {
    app()->setLocale('pap');

    // Carbon's own list has Wednesday and Thursday the wrong way round.
    expect(PracticeClock::words(PracticeClock::utc('2027-01-06 09:00')))->toBe('diaranson 6 januari, 09:00')
        ->and(PracticeClock::words(PracticeClock::utc('2027-10-07 14:30')))->toBe('diahuebs 7 october, 14:30');
});
