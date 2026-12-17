<?php

namespace Tests\Feature;

use App\Models\Backup;
use App\Models\BackupSetting;
use App\Models\Course;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    /** @var array<string, string> */
    private array $headers;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->admin = User::factory()->admin()->create();
        $this->headers = $this->headersFor($this->admin);
    }

    /** @return array<string, string> */
    private function headersFor(User $user): array
    {
        return ['Authorization' => 'Bearer '.JWTAuth::fromUser($user), 'Accept' => 'application/json'];
    }

    private function zipPath(Backup $backup): string
    {
        return Storage::disk('local')->path(Backup::find($backup->id)->file_path);
    }

    public function test_only_admins_can_use_backups(): void
    {
        $staff = User::factory()->create(['change_psd' => true]);

        $this->getJson('/api/backups', $this->headersFor($staff))->assertStatus(400)
            ->assertJsonPath('message', 'Only administrators can manage backups.');
        $this->postJson('/api/backups', [], $this->headersFor($staff))->assertStatus(400);
    }

    public function test_manual_backup_contains_all_records_and_files_and_can_be_downloaded(): void
    {
        $course = Course::factory()->create();
        Storage::disk('public')->put('questions/diagram.png', 'png-bytes');

        $id = $this->postJson('/api/backups', [], $this->headers)
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.type', 'manual')
            ->json('data.id');

        $backup = Backup::findOrFail($id);
        $this->assertSame(1, $backup->summary['tables']['courses']);
        $this->assertSame(1, $backup->summary['files']);
        $this->assertArrayNotHasKey('backups', $backup->summary['tables']);

        $zip = new ZipArchive;
        $zip->open($this->zipPath($backup));
        $manifest = json_decode($zip->getFromName('manifest.json'), true);
        $this->assertSame(BackupService::APP_ID, $manifest['app']);
        $this->assertStringContainsString($course->code, $zip->getFromName('data/courses.jsonl'));
        $this->assertSame('png-bytes', $zip->getFromName('files/questions/diagram.png'));
        $zip->close();

        $this->get("/api/backups/{$id}/download", $this->headers)->assertOk()->assertDownload($backup->file_name);

        $this->getJson('/api/backups', $this->headers)->assertOk()->assertJsonPath('data.item_list.0.id', $id);
    }

    public function test_restore_brings_back_the_backed_up_data_and_files_and_keeps_history(): void
    {
        $kept = Course::factory()->create(['code' => 'ANA 201']);
        Storage::disk('public')->put('questions/old.png', 'old');

        $backupId = $this->postJson('/api/backups', [], $this->headers)->assertOk()->json('data.id');

        $kept->forceDelete();
        Course::factory()->create(['code' => 'XYZ 999']);
        Storage::disk('public')->delete('questions/old.png');
        Storage::disk('public')->put('questions/new.png', 'new');

        $this->postJson("/api/backups/{$backupId}/restore", [], $this->headers)->assertUnprocessable();

        $this->postJson("/api/backups/{$backupId}/restore", ['confirm' => 'RESTORE'], $this->headers)
            ->assertOk()
            ->assertJsonPath('data.type', 'restore')
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.source_backup_id', $backupId);

        $this->assertSame(['ANA 201'], Course::pluck('code')->all());
        $this->assertTrue(Storage::disk('public')->exists('questions/old.png'));
        $this->assertFalse(Storage::disk('public')->exists('questions/new.png'));

        // the original backup, the automatic safety backup and the restore record are all in the history
        $this->assertSame(1, Backup::where('type', 'pre_restore')->where('status', 'completed')->count());
        $this->assertSame(3, Backup::count());

        // the admin account came back with the data, so the session still works
        $this->getJson('/api/backups', $this->headers)->assertOk();
    }

    public function test_uploaded_backup_is_verified_before_it_can_be_restored(): void
    {
        Course::factory()->create();
        $id = $this->postJson('/api/backups', [], $this->headers)->assertOk()->json('data.id');
        $path = $this->zipPath(Backup::findOrFail($id));

        $this->post('/api/backups/upload', ['file' => UploadedFile::fake()->createWithContent('b.zip', file_get_contents($path))], $this->headers)
            ->assertOk()
            ->assertJsonPath('data.type', 'uploaded')
            ->assertJsonPath('data.summary.tables.courses', 1);

        $zip = new ZipArchive;
        $zip->open($path);
        $zip->addFromString('data/courses.jsonl', "{\"id\":99}\n");
        $zip->close();

        $this->post('/api/backups/upload', ['file' => UploadedFile::fake()->createWithContent('tampered.zip', file_get_contents($path))], $this->headers)
            ->assertStatus(400)
            ->assertJsonPath('message', 'The backup is damaged or has been modified (data/courses.jsonl does not match).');

        $other = new ZipArchive;
        $otherPath = sys_get_temp_dir().'/not-a-backup.zip';
        $other->open($otherPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $other->addFromString('readme.txt', 'hello');
        $other->close();

        $this->post('/api/backups/upload', ['file' => UploadedFile::fake()->createWithContent('other.zip', file_get_contents($otherPath))], $this->headers)
            ->assertStatus(400)
            ->assertJsonPath('message', 'The file is not a backup from this CBT application.');
    }

    public function test_schedule_runs_when_due_and_keeps_only_the_latest_automatic_backups(): void
    {
        Carbon::setTestNow('2026-12-02 01:00:00');
        $this->headers = $this->headersFor($this->admin); // token issued at the frozen time

        $this->putJson('/api/backups/settings', ['enabled' => true, 'frequency' => 'daily', 'time' => '02:00', 'keep_last' => 2], $this->headers)
            ->assertOk()
            ->assertJsonPath('data.enabled', true);

        $service = app(BackupService::class);
        $this->assertNull($service->runScheduledIfDue(), 'not due before 02:00');

        foreach (['2026-12-02 02:00:30', '2026-12-03 02:01:00', '2026-12-04 02:00:00'] as $time) {
            Carbon::setTestNow($time);
            $this->assertSame('completed', $service->runScheduledIfDue()?->status);
            $this->assertNull($service->runScheduledIfDue(), 'runs once per slot');
        }

        $this->assertSame(2, Backup::where('type', 'scheduled')->count());
        $this->assertCount(2, Storage::disk('local')->files('backups'));

        $settings = BackupSetting::current();
        $settings->update(['frequency' => 'weekly', 'day_of_week' => Carbon::FRIDAY]);
        $this->assertSame('2026-12-04 02:00:00', $settings->latestSlot(now())->toDateTimeString());

        Carbon::setTestNow();
    }

    public function test_backup_can_be_deleted(): void
    {
        $id = $this->postJson('/api/backups', [], $this->headers)->assertOk()->json('data.id');
        $path = Backup::findOrFail($id)->file_path;

        $this->deleteJson("/api/backups/{$id}", [], $this->headers)->assertOk();

        $this->assertNull(Backup::find($id));
        $this->assertFalse(Storage::disk('local')->exists($path));
    }
}
