<?php

namespace App\Actions\Staff;

use App\Mail\StaffWelcome;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Stores a new or a changed login, together with what someone can be booked for. Whoever is new chooses the
 * password themselves, through the email.
 */
class SaveStaff
{
    /**
     * @param  array<string, mixed>  $values  what a login has, and "services": the ids of what they do
     */
    public function handle(User $staff, array $values): void
    {
        DB::transaction(function () use ($staff, $values) {
            if (! $staff->exists) {
                $staff->password = Str::password(40);
            }

            $staff->fill(Arr::except($values, 'services'))->save();
            $staff->services()->sync($values['services'] ?? []);

            if ($staff->wasRecentlyCreated) {
                Mail::queue(new StaffWelcome($staff));
            }
        });
    }
}
