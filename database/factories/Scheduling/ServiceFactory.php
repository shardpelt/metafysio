<?php

namespace Database\Factories\Scheduling;

use App\Models\Scheduling\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['en' => fake()->words(2, true)],
            'description' => ['en' => fake()->sentence()],
            'minutes' => 30,
            'price' => 95,
            'is_published' => true,
        ];
    }

    /** Everyone who works here does it. */
    public function configure(): static
    {
        return $this->afterCreating(fn (Service $service) => $service->practitioners()->attach(User::query()->treating()->pluck('id')));
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }
}
