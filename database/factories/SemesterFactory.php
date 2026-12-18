<?php

namespace Database\Factories;

use App\Enums\SemesterTypeEnum;
use App\Models\Semester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Semester>
 */
class SemesterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sequence' => $sequence = fake()->unique()->numberBetween(1, 9),
            'name' => 'SEMESTER '.$sequence,
            'type' => SemesterTypeEnum::REGULAR->value,
        ];
    }

    public function resit(): static
    {
        return $this->state(['type' => SemesterTypeEnum::RESIT->value]);
    }
}
