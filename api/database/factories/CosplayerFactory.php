<?php

namespace Database\Factories;

use App\Models\Cosplayer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cosplayer>
 */
class CosplayerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => fake()->unique()->words(2, true)];
    }
}
