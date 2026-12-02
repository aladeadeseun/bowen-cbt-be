<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\LecturerCourseAssignment;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class QuestionBankTest extends TestCase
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
     * @return array<string, mixed>
     */
    private function doc(string $text): array
    {
        return ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]]]];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Course $course, string $text = 'Which bone is the longest?'): array
    {
        return [
            'course_id' => $course->id,
            'question' => $this->doc($text),
            'options' => [
                ['option_text' => $this->doc('Femur'), 'is_correct' => true],
                ['option_text' => $this->doc('Tibia'), 'is_correct' => false],
            ],
        ];
    }

    private function lecturer(Course $course, bool $canCreate, bool $canEdit): User
    {
        $lecturer = User::factory()->create(['change_psd' => true]);
        LecturerCourseAssignment::create([
            'lecturer_id' => $lecturer->id,
            'course_id' => $course->id,
            'can_create_questions' => $canCreate,
            'can_edit_questions' => $canEdit,
        ]);

        return $lecturer;
    }

    public function test_admin_can_create_and_list_questions_for_a_course(): void
    {
        $headers = $this->headersFor(User::factory()->admin()->create());
        $course = Course::factory()->create();

        $this->postJson('/api/questions', $this->payload($course), $headers)->assertCreated();

        $this->assertDatabaseHas('questions', ['course_id' => $course->id]);
        $this->assertDatabaseCount('question_options', 2);

        $this->getJson("/api/questions?course_id={$course->id}", $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data.item_list')
            ->assertJsonPath('data.item_list.0.course.code', $course->code);
    }

    public function test_duplicate_question_is_rejected_within_a_course_but_allowed_in_another(): void
    {
        $headers = $this->headersFor(User::factory()->admin()->create());
        [$first, $second] = Course::factory()->count(2)->create();

        $this->postJson('/api/questions', $this->payload($first), $headers)->assertCreated();
        $this->postJson('/api/questions', $this->payload($first), $headers)->assertStatus(422);
        $this->postJson('/api/questions', $this->payload($second), $headers)->assertCreated();
    }

    public function test_lecturer_without_can_create_flag_cannot_add_questions(): void
    {
        $course = Course::factory()->create();
        $lecturer = $this->lecturer($course, canCreate: false, canEdit: true);

        $this->postJson('/api/questions', $this->payload($course), $this->headersFor($lecturer))->assertStatus(400);
    }

    public function test_lecturer_with_can_create_flag_can_add_questions(): void
    {
        $course = Course::factory()->create();
        $lecturer = $this->lecturer($course, canCreate: true, canEdit: false);

        $this->postJson('/api/questions', $this->payload($course), $this->headersFor($lecturer))->assertCreated();
    }

    public function test_lecturer_cannot_add_questions_to_unassigned_course(): void
    {
        $assigned = Course::factory()->create();
        $other = Course::factory()->create();
        $lecturer = $this->lecturer($assigned, canCreate: true, canEdit: true);

        $this->postJson('/api/questions', $this->payload($other), $this->headersFor($lecturer))->assertStatus(400);
    }

    public function test_lecturer_needs_can_edit_flag_to_toggle_questions(): void
    {
        $course = Course::factory()->create();
        $question = Question::create(['course_id' => $course->id, 'question' => $this->doc('Q'), 'date_filter' => now()->toDateString(), 'hash' => 'x']);
        $lecturer = $this->lecturer($course, canCreate: true, canEdit: false);

        $this->patchJson("/api/questions/{$question->id}/toggle", [], $this->headersFor($lecturer))->assertStatus(400);
    }

    public function test_question_course_list_is_limited_to_lecturer_assignments(): void
    {
        $canAdd = Course::factory()->create();
        $editOnly = Course::factory()->create();
        Course::factory()->create();

        $lecturer = User::factory()->create(['change_psd' => true]);
        LecturerCourseAssignment::create(['lecturer_id' => $lecturer->id, 'course_id' => $canAdd->id, 'can_create_questions' => true, 'can_edit_questions' => false]);
        LecturerCourseAssignment::create(['lecturer_id' => $lecturer->id, 'course_id' => $editOnly->id, 'can_create_questions' => false, 'can_edit_questions' => true]);

        $headers = $this->headersFor($lecturer);

        $this->getJson('/api/questions/courses/add', $headers)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $canAdd->id);
        $this->getJson('/api/questions/courses/view', $headers)->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_admin_sees_every_course_when_adding_questions(): void
    {
        Course::factory()->count(3)->create();

        $this->getJson('/api/questions/courses/add', $this->headersFor(User::factory()->admin()->create()))
            ->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_topic_is_saved_reuses_existing_spelling_and_filters_the_bank(): void
    {
        $headers = $this->headersFor(User::factory()->admin()->create());
        $course = Course::factory()->create();

        $this->postJson('/api/questions', [...$this->payload($course, 'Q one'), 'topic' => '  Cell   Biology '], $headers)->assertCreated();
        $this->postJson('/api/questions', [...$this->payload($course, 'Q two'), 'topic' => 'cell biology'], $headers)->assertCreated();
        $this->postJson('/api/questions', [...$this->payload($course, 'Q three'), 'topic' => 'Genetics'], $headers)->assertCreated();
        $this->postJson('/api/questions', $this->payload($course, 'Q four'), $headers)->assertCreated();

        $this->assertSame(2, Question::where('topic', 'Cell Biology')->count());

        $this->getJson("/api/questions/topics/{$course->id}", $headers)
            ->assertOk()->assertExactJson(['success' => true, 'message' => 'Topics retrieved successfully.', 'data' => ['Cell Biology', 'Genetics']]);

        $this->getJson("/api/questions?course_id={$course->id}&topic=Cell%20Biology", $headers)
            ->assertOk()->assertJsonCount(2, 'data.item_list');
        $this->getJson("/api/questions?course_id={$course->id}&topic=__none__", $headers)
            ->assertOk()->assertJsonCount(1, 'data.item_list');
    }
}
