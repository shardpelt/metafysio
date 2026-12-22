<?php

namespace App\Actions\Content;

use App\Models\Content\Text;
use Illuminate\Support\Facades\DB;

/**
 * Stores only what differs from our own text. So an emptied field gets ours back, and a text that the
 * practice never touched follows when we improve ours.
 */
class SaveTexts
{
    /**
     * @param  array<string, array<string, string|null>>  $texts  name => language => text
     */
    public function handle(string $group, array $texts): void
    {
        DB::transaction(function () use ($group, $texts) {
            foreach ($texts as $name => $typed) {
                $key = "{$group}.{$name}";
                $own = array_diff_assoc(array_filter($typed, filled(...)), Text::ours($key)->toArray());

                $own === []
                    ? Text::destroy($key)
                    : Text::query()->updateOrCreate(['key' => $key], ['value' => $own]);
            }
        });
    }
}
