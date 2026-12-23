<?php

namespace Tests;

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // A page added since the last build is not in Vite's manifest, and tests need no built frontend.
        $this->withoutVite();
    }

    /** Someone of the practice, past both factors, who just gave the password. */
    protected function actingAsStaff(StaffRole $role = StaffRole::Lead): static
    {
        return $this->actingAs(User::factory()->withTwoFactor()->create(['role' => $role]))
            ->withSession(['auth.password_confirmed_at' => now()->unix()]);
    }
}
