<?php

namespace App\Actions\Scheduling;

use App\Models\Scheduling\OpeningHour;
use Illuminate\Support\Facades\DB;

/**
 * Replaces the whole week, so what is on the screen is what there is.
 */
class SaveOpeningHours
{
    /**
     * @param  list<array{weekday: int, opens_at: string, closes_at: string}>  $hours
     */
    public function handle(array $hours): void
    {
        DB::transaction(function () use ($hours) {
            OpeningHour::query()->delete();

            foreach ($hours as $hour) {
                OpeningHour::create($hour);
            }
        });
    }
}
