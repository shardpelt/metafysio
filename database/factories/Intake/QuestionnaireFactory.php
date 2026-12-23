<?php

namespace Database\Factories\Intake;

use App\Models\Intake\Questionnaire;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Questionnaire>
 */
class QuestionnaireFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'questions' => [['text' => ['en' => 'Since when does it hurt?'], 'kind' => 'line']],
        ];
    }
}
