<?php

namespace Tests\Feature;

use App\Exports\CoursesTemplateExport;
use App\Exports\TemplateSheet;
use App\Models\Course;
use App\Models\Department;
use App\Models\Level;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class CourseUploadTest extends TestCase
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

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function sheet(array $rows): UploadedFile
    {
        $content = Excel::raw(new TemplateSheet('courses', CoursesTemplateExport::HEADINGS, $rows), ExcelType::XLSX);

        return UploadedFile::fake()->createWithContent('courses.xlsx', $content);
    }

    public function test_template_can_be_downloaded(): void
    {
        $this->get('/api/courses/download-template', $this->adminHeaders())
            ->assertOk()
            ->assertDownload('course_upload_template.xlsx');
    }

    public function test_courses_are_created_and_existing_codes_updated(): void
    {
        $headers = $this->adminHeaders();
        $level = Level::factory()->create(['name' => '200 Level']);
        Semester::factory()->create(['name' => 'FIRST SEMESTER', 'sequence' => 1]);
        $second = Semester::factory()->create(['name' => 'SECOND SEMESTER', 'sequence' => 2]);
        $anatomy = Department::factory()->create(['code' => 'ANA']);
        $physiology = Department::factory()->create(['code' => 'PHS']);
        Course::factory()->create(['code' => 'GST 101', 'title' => 'OLD TITLE', 'level_id' => $level->id, 'semester_id' => $second->id]);

        $file = $this->sheet([
            ['ana201', 'Gross Anatomy I', '200 level', 'First Semester', 3, 'ANA, phs'],
            ['GST 101', 'Use of English', '200 Level', 'SECOND SEMESTER', 2, 'ANA'],
        ]);

        $this->post('/api/courses/upload', ['file' => $file], $headers)
            ->assertOk()
            ->assertJsonPath('data.created', 1)
            ->assertJsonPath('data.updated', 1);

        $course = Course::where('code', 'ANA 201')->firstOrFail();
        $this->assertSame($level->id, $course->level_id);
        $this->assertEqualsCanonicalizing([$anatomy->id, $physiology->id], $course->departments()->pluck('departments.id')->all());
        $this->assertDatabaseHas('courses', ['code' => 'GST 101', 'title' => 'USE OF ENGLISH', 'semester_id' => $second->id]);
    }

    public function test_invalid_rows_are_reported_and_nothing_is_saved(): void
    {
        $headers = $this->adminHeaders();
        Level::factory()->create(['name' => '100 Level']);
        Semester::factory()->create(['name' => 'FIRST SEMESTER', 'sequence' => 1]);
        Department::factory()->create(['code' => 'ANA']);

        $file = $this->sheet([
            ['ANA 101', 'Valid Course', '100 Level', 'First Semester', 2, 'ANA'],
            ['BAD', 'Bad Course', '900 Level', 'Third', 2, 'XYZ'],
        ]);

        $response = $this->post('/api/courses/upload', ['file' => $file], $headers)->assertStatus(422);

        $message = $response->json('errors.row0.0');
        $this->assertStringContainsString('Row 3', $message);
        $this->assertStringContainsString('unknown level', $message);
        $this->assertStringContainsString('XYZ', $message);
        $this->assertStringContainsString('unknown semester', $message);
        $this->assertDatabaseCount('courses', 0);
    }
}
