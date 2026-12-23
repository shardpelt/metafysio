<?php

namespace App\Actions\Scheduling;

use App\Models\Scheduling\OpeningHour;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Replaces the whole week of a practitioner, so what is on the screen is what there is.
 */
class SaveOpeningHours
{
    /**
     * @param  list<array{weekday: int, opens_at: string, closes_at: string}>  $hours
     */
    public function handle(User $practitioner, array $hours): void
    {
        DB::transaction(function () use ($practitioner, $hours) {
            OpeningHour::query()->where('practitioner_id', $practitioner->id)->delete();

            foreach ($hours as $hour) {
                OpeningHour::create([...$hour, 'practitioner_id' => $practitioner->id]);
            }
        });
    }
}
