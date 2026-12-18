<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Department;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamType;
use App\Models\Level;
use App\Models\Question;
use App\Models\Semester;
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
            'semester_id' => $this->course->semester_id,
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

    private function enrollment(?Exam $exam = null, ?Level $level = null): StudentEnrollment
    {
        $enrollment = StudentEnrollment::factory()
            ->for(Student::factory())
            ->for($this->session)
            ->for($level ?? $this->course->level)
            ->create();

        $exam?->students()->attach($enrollment->student_id);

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
        $otherCourse = Course::factory()->create(['level_id' => $this->course->level_id]);
        Exam::create($this->examPayload(['course_id' => $otherCourse->id, 'semester_id' => $otherCourse->semester_id]));

        $this->getJson("/api/exams?academic_session_id={$this->session->id}&level_id={$this->course->level_id}&semester_id={$this->course->semester_id}", $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data.item_list')
            ->assertJsonPath('data.item_list.0.id', $exam->id);
    }

    public function test_regular_semester_exam_only_takes_a_course_from_that_semester(): void
    {
        $otherSemester = Semester::factory()->create();

        $this->postJson('/api/exams', $this->examPayload(['semester_id' => $otherSemester->id]), $this->adminHeaders())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('course_id');

        $this->assertDatabaseCount('exams', 0);
    }

    public function test_resit_semester_exam_takes_a_course_from_any_semester_alongside_its_regular_exam(): void
    {
        $headers = $this->adminHeaders();
        $erp = Semester::factory()->resit()->create();

        // the course's regular exam and its ERP exam are different sittings, so both are allowed
        $this->postJson('/api/exams', $this->examPayload(), $headers)->assertCreated();

        $this->postJson('/api/exams', $this->examPayload(['semester_id' => $erp->id]), $headers)
            ->assertCreated()
            ->assertJsonPath('data.semester.id', $erp->id)
            ->assertJsonPath('data.course.semester.id', $this->course->semester_id);

        // but only one ERP exam of a type per course
        $this->postJson('/api/exams', $this->examPayload(['semester_id' => $erp->id]), $headers)->assertStatus(400);
    }

    public function test_exams_are_filtered_by_the_semester_they_are_sat_in(): void
    {
        $headers = $this->adminHeaders();
        $erp = Semester::factory()->resit()->create();
        $this->createExam();
        $erpExam = Exam::create($this->examPayload(['semester_id' => $erp->id]));

        $this->getJson("/api/exams?academic_session_id={$this->session->id}&semester_id={$erp->id}", $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data.item_list')
            ->assertJsonPath('data.item_list.0.id', $erpExam->id);
    }

    public function test_exam_semester_is_fixed_once_students_are_added(): void
    {
        $erp = Semester::factory()->resit()->create();
        $exam = $this->createExam();
        $this->enrollment($exam);

        $this->putJson("/api/exams/{$exam->id}", $this->examPayload(['semester_id' => $erp->id]), $this->adminHeaders())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('semester_id');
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

    public function test_student_dashboard_lists_ongoing_exams_they_were_added_to_only(): void
    {
        $exam = $this->createExam();
        $enrollment = $this->enrollment($exam);
        // another student's newer enrollment must not leak into this student's dashboard
        $this->enrollment();

        $this->getJson('/api/student/dashboard', ['Authorization' => 'Bearer '.JWTAuth::fromUser($enrollment->student), 'Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $exam->id)
            ->assertJsonPath('data.0.course.code', $this->course->code);
    }

    public function test_student_exam_history_lists_own_attempts_and_hides_unreleased_scores(): void
    {
        $exam = $this->createExam();
        $enrollment = $this->enrollment($exam);
        $other = $this->enrollment($exam);
        $attempt = ['exam_id' => $exam->id, 'attempt_number' => 1, 'started_at' => now(), 'submitted_at' => now(), 'status' => 'submitted', 'score' => 7, 'percentage' => 70];
        ExamAttempt::create($attempt + ['student_id' => $enrollment->student_id]);
        ExamAttempt::create($attempt + ['student_id' => $other->student_id]);
        $headers = ['Authorization' => 'Bearer '.JWTAuth::fromUser($enrollment->student), 'Accept' => 'application/json'];

        $this->getJson('/api/student/exam-history', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.exam.course.code', $this->course->code)
            ->assertJsonPath('data.0.result_visible', false)
            ->assertJsonPath('data.0.score', null);

        $exam->update(['show_result_to_students' => true]);

        $this->getJson('/api/student/exam-history', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.result_visible', true)
            ->assertJsonPath('data.0.score', '7.00');
    }

    public function test_student_not_added_to_exam_sees_no_exam_and_cannot_start_it(): void
    {
        $exam = $this->createExam();
        $this->enrollment($exam);
        $outsider = $this->enrollment();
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
        $enrollment = $this->enrollment($exam);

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

    public function test_exam_questions_can_be_filtered_by_topic(): void
    {
        $headers = $this->adminHeaders();
        $exam = $this->createExam();
        $this->question($this->course)->update(['topic' => 'Genetics']);
        $this->question($this->course)->update(['topic' => 'Cell Biology']);
        $this->question($this->course);

        $this->getJson("/api/exams/{$exam->id}/question-topics", $headers)
            ->assertOk()->assertJsonPath('data', ['Cell Biology', 'Genetics']);

        $this->getJson("/api/exams/{$exam->id}/questions?topic=Genetics", $headers)
            ->assertOk()->assertJsonCount(1, 'data.item_list')->assertJsonPath('data.item_list.0.topic', 'Genetics');

        $this->getJson("/api/exams/{$exam->id}/questions?topic=__none__", $headers)
            ->assertOk()->assertJsonCount(1, 'data.item_list');
    }
}
