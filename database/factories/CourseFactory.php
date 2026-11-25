<?php

namespace Database\Factories;

use App\Enums\Semester;
use App\Models\Course;
use App\Models\Level;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')).' '.fake()->numberBetween(100, 699),
            'title' => strtoupper(fake()->words(3, true)),
            'level_id' => Level::factory(),
            'semester' => fake()->randomElement(Semester::cases()),
            'units' => fake()->numberBetween(1, 6),
        ];
    }
}
