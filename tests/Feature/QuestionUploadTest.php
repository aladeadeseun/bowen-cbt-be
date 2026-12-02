<?php

namespace Tests\Feature;

use App\Exports\QuestionsTemplateExport;
use App\Exports\TemplateSheet;
use App\Models\Course;
use App\Models\LecturerCourseAssignment;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class QuestionUploadTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function headersFor(User $user): array
    {
        return ['Authorization' => 'Bearer '.JWTAuth::fromUser($user), 'Accept' => 'application/json'];
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function sheet(array $rows): UploadedFile
    {
        $content = Excel::raw(new TemplateSheet('questions', QuestionsTemplateExport::HEADINGS, $rows), ExcelType::XLSX);

        return UploadedFile::fake()->createWithContent('questions.xlsx', $content);
    }

    private function lecturer(Course $course, bool $canCreate): User
    {
        $lecturer = User::factory()->create(['change_psd' => true]);
        LecturerCourseAssignment::create([
            'lecturer_id' => $lecturer->id,
            'course_id' => $course->id,
            'can_create_questions' => $canCreate,
            'can_edit_questions' => true,
        ]);

        return $lecturer;
    }

    public function test_template_can_be_downloaded(): void
    {
        $this->get('/api/questions/download-template', $this->headersFor(User::factory()->admin()->create()))
            ->assertOk()
            ->assertDownload('question_upload_template.xlsx');
    }

    public function test_questions_are_created_and_duplicates_skipped(): void
    {
        $headers = $this->headersFor(User::factory()->admin()->create());
        $course = Course::factory()->create();

        $file = $this->sheet([
            ['Which bone is the longest?', 'Humerus', 'Femur', 'Tibia', '', '', '', 'b'],
            ['How many chambers does the heart have?', 2, 3, 4, 5, '', '', 'C'],
            ['which bone is the  LONGEST?', 'A', 'B', '', '', '', '', 'A'],
        ]);

        $this->post('/api/questions/upload', ['course_id' => $course->id, 'file' => $file], $headers)
            ->assertOk()
            ->assertJsonPath('data.created', 2)
            ->assertJsonPath('data.skipped', 1);

        $question = Question::where('course_id', $course->id)->with('options')->oldest('id')->firstOrFail();
        $this->assertSame('Which bone is the longest?', $question->question['content'][0]['content'][0]['text']);
        $this->assertCount(3, $question->options);
        $this->assertSame(['Femur'], $question->options->where('is_correct', true)->map(fn ($o) => $o->option_text['content'][0]['content'][0]['text'])->values()->all());

        // uploading the same file again adds nothing
        $again = $this->sheet([['Which bone is the longest?', 'Humerus', 'Femur', '', '', '', '', 'B']]);
        $this->post('/api/questions/upload', ['course_id' => $course->id, 'file' => $again], $headers)
            ->assertOk()
            ->assertJsonPath('data.created', 0)
            ->assertJsonPath('data.skipped', 1);
    }

    public function test_invalid_rows_are_reported_and_nothing_is_saved(): void
    {
        $headers = $this->headersFor(User::factory()->admin()->create());
        $course = Course::factory()->create();

        $file = $this->sheet([
            ['Valid question?', 'Yes', 'No', '', '', '', '', 'A'],
            ['', 'Only one', '', '', '', '', '', 'C'],
        ]);

        $message = $this->post('/api/questions/upload', ['course_id' => $course->id, 'file' => $file], $headers)
            ->assertStatus(422)
            ->json('errors.row0.0');

        $this->assertStringContainsString('Row 3', $message);
        $this->assertStringContainsString('question is empty', $message);
        $this->assertStringContainsString('at least two options', $message);
        $this->assertStringContainsString('correct option (C) is empty', $message);
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_lecturer_can_only_upload_to_courses_they_may_add_questions_to(): void
    {
        $course = Course::factory()->create();
        $lecturer = $this->lecturer($course, canCreate: false);

        $file = $this->sheet([['Valid question?', 'Yes', 'No', '', '', '', '', 'A']]);

        $this->post('/api/questions/upload', ['course_id' => $course->id, 'file' => $file], $this->headersFor($lecturer))
            ->assertStatus(400);

        $this->assertDatabaseCount('questions', 0);
    }

    public function test_assigned_lecturer_can_upload(): void
    {
        $course = Course::factory()->create();
        $lecturer = $this->lecturer($course, canCreate: true);

        $file = $this->sheet([['Valid question?', 'Yes', 'No', '', '', '', '', 'A']]);

        $this->post('/api/questions/upload', ['course_id' => $course->id, 'file' => $file], $this->headersFor($lecturer))
            ->assertOk()
            ->assertJsonPath('data.created', 1);

        $this->assertDatabaseHas('questions', ['course_id' => $course->id, 'creator_id' => $lecturer->id]);
    }

    public function test_upload_saves_optional_topic_and_accepts_old_templates_without_it(): void
    {
        $headers = $this->headersFor(User::factory()->admin()->create());
        $course = Course::factory()->create();
        Question::create(['course_id' => $course->id, 'question' => ['type' => 'doc', 'content' => []], 'topic' => 'Skeletal System', 'hash' => 'x', 'date_filter' => now()->toDateString()]);

        $file = $this->sheet([
            ['Which bone is the longest?', 'Humerus', 'Femur', '', '', '', '', 'B', 'skeletal  system'],
            ['How many chambers does the heart have?', '3', '4', '', '', '', '', 'B', ''],
        ]);

        $this->post('/api/questions/upload', ['course_id' => $course->id, 'file' => $file], $headers)
            ->assertOk()->assertJsonPath('data.created', 2);

        $this->assertSame(2, Question::where('course_id', $course->id)->where('topic', 'Skeletal System')->count());
        $this->assertSame(1, Question::where('course_id', $course->id)->whereNull('topic')->count());

        $old = UploadedFile::fake()->createWithContent('old.xlsx', Excel::raw(
            new TemplateSheet('questions', array_slice(QuestionsTemplateExport::HEADINGS, 0, 8), [['What is a cell?', 'A unit', 'A tissue', '', '', '', '', 'A']]),
            ExcelType::XLSX
        ));

        $this->post('/api/questions/upload', ['course_id' => $course->id, 'file' => $old], $headers)
            ->assertOk()->assertJsonPath('data.created', 1);
    }
}
