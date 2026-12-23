<?php

namespace Database\Factories\Dossier;

use App\Enums\Dossier\Region;
use App\Models\Dossier\Complaint;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Complaint>
 */
class ComplaintFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['region' => Region::Shoulder, 'name' => fake()->unique()->words(2, true)];
    }
}
