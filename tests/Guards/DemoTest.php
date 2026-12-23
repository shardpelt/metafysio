<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;

test('only the demo empties its database by itself', function () {
    Artisan::all(); // starts the console, which is what reads the schedule
    $events = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event) => str_contains((string) $event->command, 'migrate:fresh'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->runsInEnvironment('demo'))->toBeTrue()
        ->and($events->first()->runsInEnvironment('production'))->toBeFalse()
        ->and($events->first()->runsInEnvironment('local'))->toBeFalse();
});
