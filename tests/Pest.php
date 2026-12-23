<?php

use App\Models\Scheduling\OpeningHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Guards');

/** Who treats, in a test that needs only one. Make them before the service, which is then theirs. */
function practitioner(): User
{
    return User::query()->treating()->first() ?? User::factory()->create();
}

/** Someone can be booked on this weekday, 1 is Monday. */
function opened(int $weekday, string $from, string $until, ?User $practitioner = null): OpeningHour
{
    return OpeningHour::create([
        'practitioner_id' => ($practitioner ?? practitioner())->id, 'weekday' => $weekday, 'opens_at' => $from, 'closes_at' => $until,
    ]);
}
