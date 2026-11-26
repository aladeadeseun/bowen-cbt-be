<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Level;
use App\Models\Semester;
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
            'semester_id' => Semester::factory(),
            'units' => fake()->numberBetween(1, 6),
        ];
    }
}
