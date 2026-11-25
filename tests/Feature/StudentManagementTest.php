<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Level;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class StudentManagementTest extends TestCase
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

    public function test_admin_can_create_student_in_department_and_level(): void
    {
        $headers = $this->adminHeaders();
        $session = AcademicSession::factory()->current()->create();
        $department = Department::factory()->create();
        $level = Level::factory()->create();

        $this->postJson('/api/students', [
            'matric_number' => ' mmu/24/001 ',
            'first_name' => 'Ada',
            'last_name' => 'Obi',
            'gender' => 'female',
            'department_id' => $department->id,
            'level_id' => $level->id,
            'academic_session_id' => $session->id,
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('data.matric_number', 'MMU/24/001')
            ->assertJsonPath('data.department.id', $department->id)
            ->assertJsonPath('data.department.faculty.id', $department->faculty_id)
            ->assertJsonPath('data.latest_enrollment.level.id', $level->id);

        $this->assertDatabaseHas('student_enrollments', ['level_id' => $level->id, 'academic_session_id' => $session->id]);
    }

    public function test_department_and_level_are_required_when_creating_student(): void
    {
        $headers = $this->adminHeaders();
        $session = AcademicSession::factory()->current()->create();

        $this->postJson('/api/students', [
            'matric_number' => 'MMU/24/002',
            'first_name' => 'Ada',
            'last_name' => 'Obi',
            'gender' => 'female',
            'academic_session_id' => $session->id,
        ], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['department_id', 'level_id'], 'errors');
    }

    public function test_students_can_be_filtered_by_faculty_department_and_level(): void
    {
        $headers = $this->adminHeaders();
        $session = AcademicSession::factory()->current()->create();
        [$anatomy, $nursing] = Department::factory()->count(2)->create();
        [$level100, $level200] = [Level::factory()->create(['sequence_level' => 1]), Level::factory()->create(['sequence_level' => 2])];

        $target = Student::factory()->for($anatomy)->create();
        StudentEnrollment::factory()->for($target)->for($session)->for($level200)->create();

        $other = Student::factory()->for($nursing)->create();
        StudentEnrollment::factory()->for($other)->for($session)->for($level100)->create();

        $this->getJson("/api/students?department_id={$anatomy->id}", $headers)
            ->assertOk()->assertJsonCount(1, 'data.item_list')->assertJsonPath('data.item_list.0.id', $target->id);

        $this->getJson("/api/students?faculty_id={$nursing->faculty_id}", $headers)
            ->assertOk()->assertJsonCount(1, 'data.item_list')->assertJsonPath('data.item_list.0.id', $other->id);

        $this->getJson("/api/students?level_id={$level200->id}", $headers)
            ->assertOk()->assertJsonCount(1, 'data.item_list')->assertJsonPath('data.item_list.0.id', $target->id);
    }

    public function test_students_can_be_imported_into_a_department_and_level(): void
    {
        $headers = $this->adminHeaders();
        $session = AcademicSession::factory()->current()->create();
        $department = Department::factory()->create();
        $level = Level::factory()->create();

        $csv = "matric_number,first_name,middle_name,last_name,gender,phone,address\n"
            ."mmu/24/010,Ada,,Obi,Female,08012345678,Lagos\n"
            ."MMU/24/011,Tunde,,Bello,male,,\n";

        $this->post('/api/students/upload', [
            'file' => UploadedFile::fake()->createWithContent('students.csv', $csv),
            'academic_session_id' => $session->id,
            'department_id' => $department->id,
            'level_id' => $level->id,
        ], $headers)->assertOk()->assertJsonCount(2, 'data');

        $this->assertDatabaseHas('students', ['matric_number' => 'MMU/24/010', 'department_id' => $department->id, 'phone' => '08012345678']);
        $this->assertDatabaseCount('student_enrollments', 2);
        $this->assertDatabaseHas('student_enrollments', ['level_id' => $level->id]);
    }

    public function test_student_logs_in_with_matric_number(): void
    {
        Student::factory()->create(['matric_number' => 'MMU/24/020']);

        $this->postJson('/api/student/login', ['matricNumber' => 'MMU/24/020', 'password' => '123456'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'user']]);

        $this->postJson('/api/student/login', ['admissionNumber' => 'MMU/24/020', 'password' => '123456'])
            ->assertStatus(400);
    }
}
