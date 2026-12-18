<?php

namespace Tests\Feature;

use App\Exports\ExamStudentsTemplateExport;
use App\Exports\TemplateSheet;
use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Department;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamType;
use App\Models\Level;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class ExamStudentTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string> */
    private array $headers;

    private AcademicSession $session;

    private Level $level;

    private Department $anatomy;

    private Exam $exam;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->admin()->create();
        $this->headers = ['Authorization' => 'Bearer '.JWTAuth::fromUser($admin), 'Accept' => 'application/json'];

        $this->session = AcademicSession::factory()->current()->create();
        $this->level = Level::factory()->create(['sequence_level' => 2]);
        $this->anatomy = Department::factory()->create();
        $course = Course::factory()->create(['level_id' => $this->level->id]);
        $course->departments()->attach($this->anatomy);

        $this->exam = Exam::create([
            'academic_session_id' => $this->session->id,
            'exam_type_id' => ExamType::create(['name' => 'FIRST SEMESTER EXAM'])->id,
            'course_id' => $course->id,
            'semester_id' => $course->semester_id,
            'duration_minutes' => 60,
            'total_marks' => 1,
            'starts_at' => now()->subHour()->toDateTimeString(),
            'ends_at' => now()->addHours(2)->toDateTimeString(),
            'randomize_options' => false,
            'randomize_questions' => false,
            'show_result_to_students' => false,
        ]);
    }

    private function enroll(Department $department, Level $level, string $status = 'active', ?string $matric = null, ?AcademicSession $session = null): StudentEnrollment
    {
        $student = Student::factory()->for($department)->create($matric ? ['matric_number' => $matric] : []);

        return StudentEnrollment::factory()->for($student)->for($session ?? $this->session)->for($level)->create(['status' => $status]);
    }

    private function url(string $suffix = ''): string
    {
        return "/api/exams/{$this->exam->id}/students{$suffix}";
    }

    private function candidatesUrl(Department $department, Level $level): string
    {
        return $this->url("/candidates?faculty_id={$department->faculty_id}&department_id={$department->id}&level_id={$level->id}");
    }

    public function test_candidates_need_faculty_department_and_level(): void
    {
        $this->getJson($this->url('/candidates'), $this->headers)->assertUnprocessable()
            ->assertJsonValidationErrors(['faculty_id', 'department_id', 'level_id']);

        $other = Department::factory()->create();
        $this->getJson($this->url("/candidates?faculty_id={$other->faculty_id}&department_id={$this->anatomy->id}&level_id={$this->level->id}"), $this->headers)
            ->assertUnprocessable()->assertJsonValidationErrors(['department_id']);
    }

    public function test_candidates_are_active_session_students_in_the_chosen_group_not_on_the_exam(): void
    {
        $match = $this->enroll($this->anatomy, $this->level);
        $onExam = $this->enroll($this->anatomy, $this->level);
        $this->exam->students()->attach($onExam->student_id);
        $this->enroll(Department::factory()->create(), $this->level);
        $this->enroll($this->anatomy, Level::factory()->create(['sequence_level' => 1]));
        $this->enroll($this->anatomy, $this->level, 'withdrawn');
        $this->enroll($this->anatomy, $this->level, session: AcademicSession::factory()->create());

        $this->getJson($this->candidatesUrl($this->anatomy, $this->level), $this->headers)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $match->id);
    }

    public function test_carry_over_students_are_loaded_under_their_own_group_and_can_be_added_listed_and_removed(): void
    {
        $dept = Department::factory()->create();
        $level = Level::factory()->create(['sequence_level' => 4]);
        $carry = $this->enroll($dept, $level);

        $this->getJson($this->candidatesUrl($dept, $level), $this->headers)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $carry->id);

        $this->postJson($this->url(), ['enrollment_ids' => [$carry->id]], $this->headers)
            ->assertOk()->assertJsonPath('data.added', 1);

        $this->getJson($this->url(), $this->headers)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $carry->id);

        $this->deleteJson($this->url(), ['enrollment_ids' => [$carry->id]], $this->headers)->assertOk();
        $this->assertSame(0, $this->exam->students()->count());
    }

    public function test_students_from_another_session_or_inactive_cannot_be_added(): void
    {
        $old = $this->enroll($this->anatomy, $this->level, session: AcademicSession::factory()->create());
        $withdrawn = $this->enroll($this->anatomy, $this->level, 'withdrawn');

        $this->postJson($this->url(), ['enrollment_ids' => [$old->id, $withdrawn->id]], $this->headers)
            ->assertOk()->assertJsonPath('data.added', 0);
    }

    public function test_excel_upload_adds_students_and_rejects_invalid_files(): void
    {
        $this->get('/api/exams/students/download-template', $this->headers)->assertOk()->assertDownload('exam_students_template.xlsx');

        $one = $this->enroll($this->anatomy, $this->level, matric: 'MMC/22/0001');
        $this->enroll($this->anatomy, $this->level, 'withdrawn', 'MMC/22/0009');

        $sheet = fn (array $rows) => UploadedFile::fake()->createWithContent('s.xlsx',
            Excel::raw(new TemplateSheet('students', ExamStudentsTemplateExport::HEADINGS, $rows), ExcelType::XLSX));

        $this->post($this->url('/upload'), ['file' => $sheet([['MMC/22/0001'], ['MMC/22/0009']])], $this->headers)->assertStatus(422);
        $this->assertSame(0, $this->exam->students()->count());

        $this->post($this->url('/upload'), ['file' => $sheet([['mmc/22/0001'], ['MMC/22/0001']])], $this->headers)
            ->assertOk()->assertJsonPath('data.added', 1);
        $this->assertTrue($this->exam->students()->where('students.id', $one->student_id)->exists());
    }

    public function test_students_cannot_be_added_after_the_exam_ends_unless_extended(): void
    {
        $enrollment = $this->enroll($this->anatomy, $this->level);
        $this->exam->update(['ends_at' => now()->subMinute()->toDateTimeString()]);

        $this->postJson($this->url(), ['enrollment_ids' => [$enrollment->id]], $this->headers)->assertStatus(400);
        $this->assertSame(0, $this->exam->students()->count());

        $this->exam->update(['ends_at' => now()->addHour()->toDateTimeString()]);

        $this->postJson($this->url(), ['enrollment_ids' => [$enrollment->id]], $this->headers)
            ->assertOk()->assertJsonPath('data.added', 1);
    }

    public function test_students_who_attempted_the_exam_cannot_be_removed(): void
    {
        $sat = $this->enroll($this->anatomy, $this->level);
        $notSat = $this->enroll($this->anatomy, $this->level);
        $this->exam->students()->attach([$sat->student_id, $notSat->student_id]);

        ExamAttempt::forceCreate([
            'exam_id' => $this->exam->id,
            'student_id' => $sat->student_id,
            'attempt_number' => 1,
            'started_at' => now()->subMinutes(10),
            'status' => 'in_progress',
        ]);

        $this->getJson($this->url(), $this->headers)->assertOk()
            ->assertJsonFragment(['id' => $sat->id, 'has_attempted' => true])
            ->assertJsonFragment(['id' => $notSat->id, 'has_attempted' => false]);

        $this->deleteJson($this->url(), ['enrollment_ids' => [$sat->id, $notSat->id]], $this->headers)->assertStatus(400);
        $this->assertSame(2, $this->exam->students()->count());

        $this->deleteJson($this->url(), ['enrollment_ids' => [$notSat->id]], $this->headers)->assertOk();
        $this->assertSame(1, $this->exam->students()->count());
    }
}
