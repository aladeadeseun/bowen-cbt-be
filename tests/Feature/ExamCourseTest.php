<?php

namespace Tests\Feature;

use App\Enums\Semester;
use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Department;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamType;
use App\Models\Level;
use App\Models\Question;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class ExamCourseTest extends TestCase
{
    use RefreshDatabase;

    private AcademicSession $session;

    private Course $course;

    private ExamType $examType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->session = AcademicSession::factory()->current()->create();
        $this->course = Course::factory()->create();
        $this->course->departments()->attach(Department::factory()->create());
        $this->examType = ExamType::create(['name' => 'FIRST SEMESTER EXAM']);
    }

    /**
     * @return array<string, string>
     */
    private function adminHeaders(): array
    {
        return ['Authorization' => 'Bearer '.JWTAuth::fromUser(User::factory()->admin()->create()), 'Accept' => 'application/json'];
    }

    /**
     * @return array<string, mixed>
     */
    private function examPayload(array $overrides = []): array
    {
        return [
            'academic_session_id' => $this->session->id,
            'course_id' => $this->course->id,
            'exam_type_id' => $this->examType->id,
            'duration_minutes' => 60,
            'total_marks' => 40,
            'starts_at' => now()->subHour()->toDateTimeString(),
            'ends_at' => now()->addHours(2)->toDateTimeString(),
            'randomize_options' => false,
            'randomize_questions' => false,
            'show_result_to_students' => false,
            ...$overrides,
        ];
    }

    private function createExam(): Exam
    {
        return Exam::create($this->examPayload());
    }

    private function enrollment(bool $onCourse, ?Level $level = null): StudentEnrollment
    {
        $enrollment = StudentEnrollment::factory()
            ->for(Student::factory())
            ->for($this->session)
            ->for($level ?? $this->course->level)
            ->create();

        if ($onCourse) {
            $this->course->enrollments()->attach($enrollment->id);
        }

        return $enrollment;
    }

    private function question(Course $course): Question
    {
        return Question::create([
            'course_id' => $course->id,
            'question' => ['type' => 'doc', 'content' => []],
            'date_filter' => now()->toDateString(),
            'hash' => uniqid(),
        ]);
    }

    public function test_exam_is_created_for_a_course_and_is_unique_per_session_course_and_type(): void
    {
        $headers = $this->adminHeaders();

        $this->postJson('/api/exams', $this->examPayload(), $headers)
            ->assertCreated()
            ->assertJsonPath('data.course.id', $this->course->id)
            ->assertJsonPath('data.course.level.id', $this->course->level_id);

        $this->postJson('/api/exams', $this->examPayload(), $headers)->assertStatus(400);
    }

    public function test_exams_can_be_filtered_by_level_and_semester(): void
    {
        $headers = $this->adminHeaders();
        $exam = $this->createExam();
        $otherCourse = Course::factory()->create(['semester' => $this->course->semester === Semester::FIRST ? 2 : 1]);
        Exam::create($this->examPayload(['course_id' => $otherCourse->id]));

        $this->getJson("/api/exams?academic_session_id={$this->session->id}&level_id={$this->course->level_id}&semester={$this->course->semester->value}", $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data.item_list')
            ->assertJsonPath('data.item_list.0.id', $exam->id);
    }

    public function test_only_questions_from_the_exam_course_can_be_added(): void
    {
        $headers = $this->adminHeaders();
        $exam = $this->createExam();
        $own = $this->question($this->course);
        $foreign = $this->question(Course::factory()->create());

        $this->patchJson("/api/exams/{$exam->id}/questions", ['question_ids' => [$foreign->id]], $headers)->assertUnprocessable();
        $this->patchJson("/api/exams/{$exam->id}/questions", ['question_ids' => [$own->id]], $headers)->assertOk();

        $this->assertDatabaseHas('exam_questions', ['exam_id' => $exam->id, 'question_id' => $own->id]);
    }

    public function test_eligible_students_are_those_added_to_the_course(): void
    {
        $headers = $this->adminHeaders();
        $exam = $this->createExam();
        $onCourse = $this->enrollment(onCourse: true);
        $notOnCourse = $this->enrollment(onCourse: false);

        $this->getJson("/api/exams/{$exam->id}/students", $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data.student_enrollments')
            ->assertJsonPath('data.student_enrollments.0.student_id', $onCourse->student_id);

        $this->patchJson("/api/exams/{$exam->id}/students", ['student_ids' => [$notOnCourse->student_id]], $headers)->assertUnprocessable();
        $this->patchJson("/api/exams/{$exam->id}/students", ['student_ids' => [$onCourse->student_id]], $headers)->assertOk();
    }

    public function test_student_dashboard_lists_ongoing_exams_for_their_courses_only(): void
    {
        $exam = $this->createExam();
        $enrollment = $this->enrollment(onCourse: true);
        // another student's newer enrollment must not leak into this student's dashboard
        $this->enrollment(onCourse: false);

        $this->getJson('/api/student/dashboard', ['Authorization' => 'Bearer '.JWTAuth::fromUser($enrollment->student), 'Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $exam->id)
            ->assertJsonPath('data.0.course.code', $this->course->code);
    }

    public function test_student_not_on_course_sees_no_exam_and_cannot_start_it(): void
    {
        $exam = $this->createExam();
        $this->enrollment(onCourse: true);
        $outsider = $this->enrollment(onCourse: false);
        $headers = ['Authorization' => 'Bearer '.JWTAuth::fromUser($outsider->student), 'Accept' => 'application/json'];

        $this->getJson('/api/student/dashboard', $headers)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/student/exam/{$exam->id}", $headers)
            ->assertStatus(400)
            ->assertJsonPath('message', 'You are not eligible to take this exam');
    }

    public function test_results_download_as_pdf_and_excel(): void
    {
        $headers = $this->adminHeaders();
        $exam = $this->createExam();
        $enrollment = $this->enrollment(onCourse: true);

        ExamAttempt::forceCreate([
            'exam_id' => $exam->id,
            'student_id' => $enrollment->student_id,
            'attempt_number' => 1,
            'started_at' => now()->subMinutes(30),
            'submitted_at' => now(),
            'score' => 30,
            'status' => 'submitted',
        ]);

        $pdf = $this->get("/api/exams/{$exam->id}/download-result/pdf", $headers);
        $pdf->assertOk();
        $this->assertStringContainsString('pdf', $pdf->headers->get('content-type'));

        $this->get("/api/exams/{$exam->id}/download-result/xlsx", $headers)->assertOk();
    }
}
