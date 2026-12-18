<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Level;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class StudentEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string> */
    private array $headers;

    private Level $level100;

    private Level $level200;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->admin()->create();
        $this->headers = ['Authorization' => 'Bearer '.JWTAuth::fromUser($admin), 'Accept' => 'application/json'];

        $this->level100 = Level::factory()->create(['sequence_level' => 1, 'name' => '100 Level']);
        $this->level200 = Level::factory()->create(['sequence_level' => 2, 'name' => '200 Level']);
    }

    /**
     * Creates an active enrollment for a new student in the given previous session and level.
     */
    private function enrollStudent(AcademicSession $session, Level $level, ?Department $department = null): StudentEnrollment
    {
        $student = Student::factory()->for($department ?? Department::factory())->create();

        return StudentEnrollment::factory()->for($student)->for($session)->for($level)->create();
    }

    public function test_promotion_moves_student_to_next_level_and_links_previous_enrollment(): void
    {
        $previous = AcademicSession::factory()->create(['name' => '2025/2026']);
        AcademicSession::factory()->current()->create(['name' => '2026/2027']);
        $enrollment = $this->enrollStudent($previous, $this->level100);

        $this->patchJson("/api/students/{$this->level200->id}/enrollments/promotions", [
            'enrollment_ids' => [$enrollment->id],
        ], $this->headers)->assertOk();

        $this->assertSame('promoted', $enrollment->fresh()->status);
        $this->assertDatabaseHas('student_enrollments', [
            'student_id' => $enrollment->student_id,
            'level_id' => $this->level200->id,
            'status' => 'active',
            'promoted_from_enrollment_id' => $enrollment->id,
        ]);
    }

    public function test_promotion_can_be_reversed(): void
    {
        $previous = AcademicSession::factory()->create(['name' => '2025/2026']);
        AcademicSession::factory()->current()->create(['name' => '2026/2027']);
        $enrollment = $this->enrollStudent($previous, $this->level100);

        $this->patchJson("/api/students/{$this->level200->id}/enrollments/promotions", [
            'enrollment_ids' => [$enrollment->id],
        ], $this->headers)->assertOk();

        $promoted = StudentEnrollment::where('promoted_from_enrollment_id', $enrollment->id)->firstOrFail();

        $this->patchJson("/api/students/enrollments/{$promoted->id}/reverse-promotion", [], $this->headers)->assertOk();

        $this->assertSame('active', $enrollment->fresh()->status);
        $this->assertSame('cancelled', $promoted->fresh()->status);
    }

    public function test_student_in_final_level_cannot_be_promoted(): void
    {
        $previous = AcademicSession::factory()->create(['name' => '2025/2026']);
        AcademicSession::factory()->current()->create(['name' => '2026/2027']);
        $enrollment = $this->enrollStudent($previous, $this->level200);

        $this->patchJson("/api/students/{$this->level200->id}/enrollments/promotions", [
            'enrollment_ids' => [$enrollment->id],
        ], $this->headers)->assertStatus(422);

        $this->assertSame('active', $enrollment->fresh()->status);
    }

    public function test_promotion_list_returns_next_level_and_filters_by_department(): void
    {
        $session = AcademicSession::factory()->current()->create(['name' => '2026/2027']);
        [$anatomy, $nursing] = Department::factory()->count(2)->create();
        $target = $this->enrollStudent($session, $this->level100, $anatomy);
        $this->enrollStudent($session, $this->level100, $nursing);

        $this->getJson("/api/students/{$this->level100->id}/enrollments/promotions?department_id={$anatomy->id}", $this->headers)
            ->assertOk()
            ->assertJsonCount(1, 'data.enrollments')
            ->assertJsonPath('data.enrollments.0.id', $target->id)
            ->assertJsonPath('data.nextLevel.0.id', $this->level200->id);

        $this->getJson("/api/students/{$this->level200->id}/enrollments/promotions", $this->headers)
            ->assertOk()
            ->assertJsonCount(0, 'data.nextLevel');
    }

    public function test_new_students_can_be_reassigned_to_another_level(): void
    {
        $session = AcademicSession::factory()->current()->create(['name' => '2026/2027']);
        $enrollment = $this->enrollStudent($session, $this->level100);

        $this->patchJson('/api/students/enrollments/re-assign', [
            'enrollment_ids' => [$enrollment->id],
            'level_id' => $this->level200->id,
        ], $this->headers)->assertOk();

        $this->assertSame($this->level200->id, $enrollment->fresh()->level_id);
    }

    public function test_new_students_can_be_reassigned_to_another_department_and_level(): void
    {
        $session = AcademicSession::factory()->current()->create(['name' => '2026/2027']);
        $enrollment = $this->enrollStudent($session, $this->level100);
        $nursing = Department::factory()->create();

        // department only: level stays
        $this->patchJson('/api/students/enrollments/re-assign', [
            'enrollment_ids' => [$enrollment->id],
            'department_id' => $nursing->id,
        ], $this->headers)->assertOk();

        $this->assertSame($nursing->id, $enrollment->student->fresh()->department_id);
        $this->assertSame($this->level100->id, $enrollment->fresh()->level_id);

        // both at once
        $anatomy = Department::factory()->create();
        $this->patchJson('/api/students/enrollments/re-assign', [
            'enrollment_ids' => [$enrollment->id],
            'department_id' => $anatomy->id,
            'level_id' => $this->level200->id,
        ], $this->headers)->assertOk();

        $this->assertSame($anatomy->id, $enrollment->student->fresh()->department_id);
        $this->assertSame($this->level200->id, $enrollment->fresh()->level_id);
    }

    public function test_reassignment_needs_a_new_level_or_department(): void
    {
        $session = AcademicSession::factory()->current()->create(['name' => '2026/2027']);
        $enrollment = $this->enrollStudent($session, $this->level100);

        $this->patchJson('/api/students/enrollments/re-assign', [
            'enrollment_ids' => [$enrollment->id],
        ], $this->headers)->assertUnprocessable();
    }

    public function test_status_can_be_changed_for_a_level(): void
    {
        $session = AcademicSession::factory()->current()->create(['name' => '2026/2027']);
        $enrollment = $this->enrollStudent($session, $this->level200);

        $this->patchJson("/api/students/{$this->level200->id}/enrollments", [
            'enrollment_ids' => [$enrollment->id],
            'status' => 'graduated',
        ], $this->headers)->assertOk();

        $this->assertSame('graduated', $enrollment->fresh()->status);
    }
}
