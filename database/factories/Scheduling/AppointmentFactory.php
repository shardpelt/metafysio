<?php

namespace Database\Factories\Scheduling;

use App\Enums\Scheduling\AppointmentStatus;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\PracticeClock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'practitioner_id' => fn () => User::query()->treating()->value('id') ?? User::factory(),
            'starts_at' => now()->addWeek()->startOfHour(),
            'ends_at' => fn (array $appointment) => $appointment['starts_at']->addMinutes(Service::query()->whereKey($appointment['service_id'])->value('minutes')),
            'status' => AppointmentStatus::Booked,
            'price' => fn (array $appointment) => Service::query()->whereKey($appointment['service_id'])->value('price'),
            'name' => fake()->name(),
            'date_of_birth' => fake()->dateTimeBetween('-80 years', '-18 years')->format('Y-m-d'),
            'email' => fake()->safeEmail(),
            'phone' => '+297 000 0000',
            'locale' => 'en',
        ];
    }

    /** What the clock in the practice says at the start: "2027-01-04 09:00". */
    public function at(string $localTime): static
    {
        return $this->state(['starts_at' => PracticeClock::utc($localTime)]);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => AppointmentStatus::Cancelled]);
    }
}
