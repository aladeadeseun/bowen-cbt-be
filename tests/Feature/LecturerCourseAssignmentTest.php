<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\LecturerCourseAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class LecturerCourseAssignmentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function headersFor(User $user): array
    {
        return ['Authorization' => 'Bearer '.JWTAuth::fromUser($user), 'Accept' => 'application/json'];
    }

    public function test_a_course_can_have_several_lecturers(): void
    {
        $headers = $this->headersFor(User::factory()->admin()->create());
        $course = Course::factory()->create();
        [$first, $second] = User::factory()->count(2)->create();

        foreach ([$first, $second] as $lecturer) {
            $this->postJson('/api/lecturer-course-assignments', [
                'lecturer_id' => $lecturer->id,
                'course_id' => $course->id,
                'can_create_questions' => true,
                'can_edit_questions' => false,
            ], $headers)->assertOk()->assertJsonPath('data.course.code', $course->code);
        }

        $this->assertDatabaseCount('lecturer_course_assignments', 2);
    }

    public function test_reassigning_same_lecturer_updates_permissions_instead_of_duplicating(): void
    {
        $headers = $this->headersFor(User::factory()->admin()->create());
        $course = Course::factory()->create();
        $lecturer = User::factory()->create();

        $payload = ['lecturer_id' => $lecturer->id, 'course_id' => $course->id, 'can_create_questions' => true, 'can_edit_questions' => false];
        $this->postJson('/api/lecturer-course-assignments', $payload, $headers)->assertOk();
        $this->postJson('/api/lecturer-course-assignments', [...$payload, 'can_edit_questions' => true], $headers)
            ->assertOk()
            ->assertJsonPath('data.can_edit_questions', true);

        $this->assertDatabaseCount('lecturer_course_assignments', 1);
    }

    public function test_admin_cannot_be_assigned_as_lecturer(): void
    {
        $admin = User::factory()->admin()->create();

        $this->postJson('/api/lecturer-course-assignments', [
            'lecturer_id' => $admin->id,
            'course_id' => Course::factory()->create()->id,
            'can_create_questions' => true,
            'can_edit_questions' => true,
        ], $this->headersFor($admin))->assertUnprocessable()->assertJsonValidationErrors(['lecturer_id'], 'errors');
    }

    public function test_assignments_can_be_filtered_by_department_and_removed(): void
    {
        $headers = $this->headersFor(User::factory()->admin()->create());
        $department = Department::factory()->create();
        $course = Course::factory()->create();
        $course->departments()->attach($department);

        $match = LecturerCourseAssignment::create(['lecturer_id' => User::factory()->create()->id, 'course_id' => $course->id]);
        LecturerCourseAssignment::create(['lecturer_id' => User::factory()->create()->id, 'course_id' => Course::factory()->create()->id]);

        $this->getJson("/api/lecturer-course-assignments?department_id={$department->id}", $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data.item_list')
            ->assertJsonPath('data.item_list.0.id', $match->id);

        $this->deleteJson("/api/lecturer-course-assignments/{$match->id}", [], $headers)->assertOk();
        $this->assertDatabaseMissing('lecturer_course_assignments', ['id' => $match->id]);
    }

    public function test_lecturer_sees_own_courses(): void
    {
        $lecturer = User::factory()->create(['change_psd' => true]);
        $course = Course::factory()->create();
        LecturerCourseAssignment::create(['lecturer_id' => $lecturer->id, 'course_id' => $course->id]);
        LecturerCourseAssignment::create(['lecturer_id' => User::factory()->create()->id, 'course_id' => Course::factory()->create()->id]);

        $this->getJson('/api/lecturers/courses', $this->headersFor($lecturer))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.course.id', $course->id);
    }
}
