<?php

namespace App\Actions\Records;

use App\Models\Dossier\Episode;
use App\Models\Records\Erasure;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Removes an episode that was opened by mistake. On the list of erasures too: it can hold the diagnosis of someone
 * else, who may be erased by the time that a restored backup brings it back.
 */
class RemoveEpisode
{
    public function handle(Episode $episode, User $by): void
    {
        // Together: the database refuses to remove one that has a visit after all, and then the line may not stay either.
        DB::transaction(function () use ($episode, $by) {
            // Locked first, or two who do this at the same moment both write a line. Gone since: this stops.
            Episode::query()->whereKey($episode->id)->lockForUpdate()->firstOrFail('id');

            Erasure::create(['episode_id' => $episode->id, 'appointment_ids' => [], 'user_id' => $by->id]);
            $episode->delete();
        });
    }
}
