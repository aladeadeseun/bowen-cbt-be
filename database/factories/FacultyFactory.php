<?php

namespace Database\Factories;

use App\Models\Faculty;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Faculty>
 */
class FacultyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'FACULTY OF '.strtoupper(fake()->unique()->words(2, true)),
            'code' => strtoupper(fake()->unique()->bothify('F??#')),
        ];
    }
}
