<?php

namespace App\Actions\Staff;

use App\Mail\StaffWelcome;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Gives someone a login. They choose the password themselves, through the email.
 */
class AddStaff
{
    /**
     * @param  array<string, mixed>  $details  name, email, role and whether the login is on
     */
    public function handle(array $details): User
    {
        $staff = User::create([...$details, 'password' => Str::password(40)]);

        Mail::queue(new StaffWelcome($staff));

        return $staff;
    }
}
