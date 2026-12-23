<?php

namespace Tests;

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Request;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // A page added since the last build is not in Vite's manifest, and tests need no built frontend.
        $this->withoutVite();

        // A test that plays the live site makes it answer to one name only, and PHP would keep that for the next test.
        Request::setTrustedHosts([]);
    }

    /** Someone of the practice, past both factors, who just gave the password. */
    protected function actingAsStaff(StaffRole $role = StaffRole::Lead): static
    {
        return $this->actingAs(User::factory()->withTwoFactor()->create(['role' => $role]))
            ->withSession(['auth.password_confirmed_at' => now()->unix()]);
    }
}
