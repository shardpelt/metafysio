<?php

namespace Database\Factories\Dossier;

use App\Models\Dossier\Complaint;
use App\Models\Dossier\Episode;
use App\Models\Patients\Patient;
use App\Support\PracticeClock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Episode>
 */
class EpisodeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'complaint_id' => Complaint::factory(),
            'opened_on' => PracticeClock::now()->toDateString(),
        ];
    }
}
