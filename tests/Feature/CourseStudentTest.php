<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Department;
use App\Models\Level;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class CourseStudentTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string> */
    private array $headers;

    private AcademicSession $session;

    private Level $level;

    private Department $anatomy;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->admin()->create();
        $this->headers = ['Authorization' => 'Bearer '.JWTAuth::fromUser($admin), 'Accept' => 'application/json'];

        $this->session = AcademicSession::factory()->current()->create();
        $this->level = Level::factory()->create(['sequence_level' => 2]);
        $this->anatomy = Department::factory()->create();
        $this->course = Course::factory()->create(['level_id' => $this->level->id]);
        $this->course->departments()->attach($this->anatomy);
    }

    private function enroll(Department $department, Level $level, string $status = 'active', ?AcademicSession $session = null): StudentEnrollment
    {
        $student = Student::factory()->for($department)->create();

        return StudentEnrollment::factory()->for($student)->for($session ?? $this->session)->for($level)->create(['status' => $status]);
    }

    public function test_candidates_are_active_students_in_course_level_and_departments(): void
    {
        $match = $this->enroll($this->anatomy, $this->level);
        $this->enroll(Department::factory()->create(), $this->level);           // other department
        $this->enroll($this->anatomy, Level::factory()->create(['sequence_level' => 1])); // other level
        $this->enroll($this->anatomy, $this->level, 'withdrawn');                // not active

        $this->getJson("/api/courses/{$this->course->id}/students/candidates", $this->headers)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_search_finds_carry_over_students_from_any_level_or_department(): void
    {
        $carryOver = $this->enroll(Department::factory()->create(), Level::factory()->create(['sequence_level' => 3]));
        $carryOver->student->update(['matric_number' => 'MMU/22/777']);

        $this->getJson("/api/courses/{$this->course->id}/students/candidates?search=22/777", $this->headers)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $carryOver->id);
    }

    public function test_students_can_be_added_listed_and_removed(): void
    {
        $first = $this->enroll($this->anatomy, $this->level);
        $second = $this->enroll($this->anatomy, $this->level);

        $this->postJson("/api/courses/{$this->course->id}/students", [
            'enrollment_ids' => [$first->id, $second->id],
        ], $this->headers)->assertOk()->assertJsonCount(2, 'data');

        $this->assertDatabaseCount('student_courses', 2);

        $this->getJson("/api/courses/{$this->course->id}/students", $this->headers)
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/courses/{$this->course->id}/students/candidates", $this->headers)
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->deleteJson("/api/courses/{$this->course->id}/students", [
            'enrollment_ids' => [$first->id],
        ], $this->headers)->assertOk();

        $this->assertDatabaseCount('student_courses', 1);
        $this->assertDatabaseMissing('student_courses', ['student_enrollment_id' => $first->id]);
    }

    public function test_adding_twice_does_not_duplicate_and_ignores_inactive_or_old_session_enrollments(): void
    {
        $active = $this->enroll($this->anatomy, $this->level);
        $withdrawn = $this->enroll($this->anatomy, $this->level, 'withdrawn');
        $oldSession = $this->enroll($this->anatomy, $this->level, 'active', AcademicSession::factory()->create());

        $payload = ['enrollment_ids' => [$active->id, $withdrawn->id, $oldSession->id]];

        $this->postJson("/api/courses/{$this->course->id}/students", $payload, $this->headers)
            ->assertOk()
            ->assertExactJson(['success' => true, 'data' => [$active->id], 'message' => 'Students added to course successfully.']);

        $this->postJson("/api/courses/{$this->course->id}/students", $payload, $this->headers)->assertOk();

        $this->assertDatabaseCount('student_courses', 1);
    }
}
