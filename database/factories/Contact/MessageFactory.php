<?php

namespace Database\Factories\Contact;

use App\Models\Contact\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'reply_to' => fake()->safeEmail(),
            'text' => fake()->sentence(),
        ];
    }
}
