<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\TelegramMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TelegramMessage>
 */
class TelegramMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['post_id' => Post::factory(), 'chat_id' => '-100', 'message_id' => fake()->unique()->numberBetween(1, 100000)];
    }
}
