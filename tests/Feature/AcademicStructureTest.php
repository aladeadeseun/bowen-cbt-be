<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Level;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class AcademicStructureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function adminHeaders(): array
    {
        $admin = User::factory()->admin()->create();

        return ['Authorization' => 'Bearer '.JWTAuth::fromUser($admin), 'Accept' => 'application/json'];
    }

    public function test_admin_can_create_update_and_list_faculties(): void
    {
        $headers = $this->adminHeaders();

        $id = $this->postJson('/api/faculties', ['name' => 'Basic Medical Sciences', 'code' => 'bms'], $headers)
            ->assertCreated()
            ->assertJsonPath('data.name', 'BASIC MEDICAL SCIENCES')
            ->assertJsonPath('data.code', 'BMS')
            ->json('data.id');

        $this->putJson("/api/faculties/{$id}", ['name' => 'Basic Medical Sciences', 'code' => 'FBMS'], $headers)
            ->assertOk()
            ->assertJsonPath('data.code', 'FBMS');

        $this->getJson('/api/faculties', $headers)->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_faculty_with_departments_cannot_be_deleted(): void
    {
        $headers = $this->adminHeaders();
        $department = Department::factory()->create();

        $this->deleteJson("/api/faculties/{$department->faculty_id}", [], $headers)->assertStatus(400);
        $this->assertNotSoftDeleted($department->faculty);
    }

    public function test_departments_can_be_filtered_by_faculty(): void
    {
        $headers = $this->adminHeaders();
        $faculty = Faculty::factory()->create();

        $this->postJson('/api/departments', ['faculty_id' => $faculty->id, 'name' => 'Anatomy', 'code' => 'ana'], $headers)
            ->assertCreated()
            ->assertJsonPath('data.faculty.id', $faculty->id)
            ->assertJsonPath('data.code', 'ANA');

        Department::factory()->create();

        $this->getJson("/api/departments?faculty_id={$faculty->id}", $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'ANATOMY');
    }

    public function test_level_name_is_derived_from_sequence(): void
    {
        $headers = $this->adminHeaders();

        $this->postJson('/api/levels', ['sequence_level' => 3], $headers)
            ->assertCreated()
            ->assertJsonPath('data.name', '300 Level');

        $this->postJson('/api/levels', ['sequence_level' => 3], $headers)
            ->assertUnprocessable();
    }

    public function test_course_can_be_shared_by_several_departments(): void
    {
        $headers = $this->adminHeaders();
        $level = Level::factory()->create();
        [$first, $second] = Semester::factory()->count(2)->create();
        [$anatomy, $nursing] = Department::factory()->count(2)->create();

        $id = $this->postJson('/api/courses', [
            'code' => 'ana201',
            'title' => 'Gross Anatomy I',
            'level_id' => $level->id,
            'semester_id' => $first->id,
            'units' => 3,
            'department_ids' => [$anatomy->id, $nursing->id],
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('data.code', 'ANA 201')
            ->assertJsonPath('data.semester.id', $first->id)
            ->assertJsonCount(2, 'data.departments')
            ->json('data.id');

        $this->getJson("/api/courses?department_id={$nursing->id}", $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $id);

        $this->putJson("/api/courses/{$id}", [
            'code' => 'ANA 201',
            'title' => 'Gross Anatomy I',
            'level_id' => $level->id,
            'semester_id' => $second->id,
            'units' => 3,
            'department_ids' => [$anatomy->id],
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.semester.id', $second->id)
            ->assertJsonCount(1, 'data.departments');
    }

    public function test_course_requires_semester_and_at_least_one_department(): void
    {
        $headers = $this->adminHeaders();

        $this->postJson('/api/courses', [
            'code' => 'GST 101',
            'title' => 'Use of English',
            'level_id' => Level::factory()->create()->id,
            'semester_id' => 999,
            'units' => 2,
            'department_ids' => [],
        ], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['semester_id', 'department_ids'], 'errors');
    }

    public function test_courses_can_be_filtered_by_level_and_semester(): void
    {
        $headers = $this->adminHeaders();
        $course = Course::factory()->create();
        Course::factory()->create(['level_id' => $course->level_id]);

        $this->getJson("/api/courses?level_id={$course->level_id}&semester_id={$course->semester_id}", $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $course->id);
    }

    public function test_staff_without_permission_cannot_create_faculty(): void
    {
        $staff = User::factory()->create(['change_psd' => true]);
        $headers = ['Authorization' => 'Bearer '.JWTAuth::fromUser($staff), 'Accept' => 'application/json'];

        $this->postJson('/api/faculties', ['name' => 'Clinical Sciences', 'code' => 'CLS'], $headers)
            ->assertStatus(400);

        $this->assertDatabaseCount('faculties', 0);
    }

    public function test_admin_can_manage_semesters(): void
    {
        $headers = $this->adminHeaders();

        $id = $this->postJson('/api/semesters', ['name' => 'First Semester', 'sequence' => 1, 'type' => 'regular'], $headers)
            ->assertCreated()
            ->assertJsonPath('data.name', 'FIRST SEMESTER')
            ->json('data.id');

        $this->postJson('/api/semesters', ['name' => 'Another', 'sequence' => 1, 'type' => 'regular'], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sequence'], 'errors');

        $this->putJson("/api/semesters/{$id}", ['name' => 'Harmattan Semester', 'sequence' => 1, 'type' => 'regular'], $headers)
            ->assertOk()
            ->assertJsonPath('data.name', 'HARMATTAN SEMESTER');

        $this->getJson('/api/semesters', $headers)->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_semester_type_cannot_change_once_it_has_courses(): void
    {
        $course = Course::factory()->create();
        $semester = $course->semester;

        $this->putJson("/api/semesters/{$semester->id}", ['name' => $semester->name, 'sequence' => $semester->sequence, 'type' => 'resit'], $this->adminHeaders())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('type');
    }

    public function test_hyphenated_course_codes_are_accepted_and_normalised(): void
    {
        $headers = $this->adminHeaders();
        $level = Level::factory()->create();
        $semester = Semester::factory()->create();
        $department = Department::factory()->create();
        $payload = ['title' => 'Library Studies', 'level_id' => $level->id, 'semester_id' => $semester->id, 'units' => 1, 'department_ids' => [$department->id]];

        $this->postJson('/api/courses', ['code' => 'bui - lib101', ...$payload], $headers)
            ->assertCreated()
            ->assertJsonPath('data.code', 'BUI-LIB 101');

        $this->postJson('/api/courses', ['code' => 'ana :201', ...$payload], $headers)
            ->assertCreated()
            ->assertJsonPath('data.code', 'ANA: 201');

        $this->postJson('/api/courses', ['code' => 'BUI-LIB-X 101', ...$payload], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    public function test_course_cannot_be_put_in_a_resit_semester(): void
    {
        $erp = Semester::factory()->resit()->create();
        $level = Level::factory()->create();
        $department = Department::factory()->create();

        $this->postJson('/api/courses', [
            'code' => 'ANA 201', 'title' => 'Gross Anatomy I', 'level_id' => $level->id,
            'semester_id' => $erp->id, 'units' => 3, 'department_ids' => [$department->id],
        ], $this->adminHeaders())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('semester_id');
    }

    public function test_semester_with_courses_cannot_be_deleted(): void
    {
        $headers = $this->adminHeaders();
        $course = Course::factory()->create();

        $this->deleteJson("/api/semesters/{$course->semester_id}", [], $headers)->assertStatus(400);
        $this->assertNotSoftDeleted($course->semester);

        $unused = Semester::factory()->create();
        $this->deleteJson("/api/semesters/{$unused->id}", [], $headers)->assertOk();
        $this->assertSoftDeleted($unused);
    }
}
