<?php

namespace Database\Factories;

use App\Enums\Semester;
use App\Models\AcademicSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicSession>
 */
class AcademicSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->numerify('20##/20##'),
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->addMonths(11),
            'is_current' => false,
            'current_semester' => Semester::FIRST,
        ];
    }

    public function current(): static
    {
        return $this->state(fn () => ['is_current' => true]);
    }
}
