<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\Level;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentEnrollment>
 */
class StudentEnrollmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'academic_session_id' => AcademicSession::factory(),
            'level_id' => Level::factory(),
            'enrolled_at' => now(),
            'status' => 'active',
        ];
    }
}
