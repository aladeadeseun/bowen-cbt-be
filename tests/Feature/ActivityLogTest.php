<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Level;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function headersFor(User $user): array
    {
        return ['Authorization' => 'Bearer '.JWTAuth::fromUser($user), 'Accept' => 'application/json'];
    }

    public function test_admin_changes_are_logged_with_module_permission_and_outcome(): void
    {
        $admin = User::factory()->admin()->create();

        $this->postJson('/api/levels', ['name' => '100 Level', 'sequence_level' => 1], $this->headersFor($admin))->assertCreated();

        $log = ActivityLog::sole();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($admin->name, $log->user_name);
        $this->assertSame('create', $log->event);
        $this->assertSame('Levels', $log->module);
        $this->assertTrue($log->succeeded);
        $this->assertSame(201, $log->status_code);
        $this->assertSame('100 Level', $log->payload['name']);
    }

    public function test_refused_staff_actions_are_logged_as_failed(): void
    {
        $staff = User::factory()->create(['change_psd' => true]);

        $this->postJson('/api/levels', ['name' => '100 Level', 'sequence_level' => 1], $this->headersFor($staff));

        $log = ActivityLog::sole();
        $this->assertSame($staff->id, $log->user_id);
        $this->assertFalse($log->succeeded);
        $this->assertGreaterThanOrEqual(400, $log->status_code);
        $this->assertDatabaseCount('levels', 0);
    }

    public function test_reads_are_not_logged_but_downloads_are(): void
    {
        $admin = User::factory()->admin()->create();
        $headers = $this->headersFor($admin);

        $this->getJson('/api/levels', $headers)->assertOk();
        $this->assertDatabaseCount('activity_logs', 0);

        $this->get('/api/courses/download-template', $headers)->assertOk();
        $this->assertSame('download', ActivityLog::sole()->event);
    }

    public function test_secrets_are_redacted_from_the_stored_payload(): void
    {
        $admin = User::factory()->admin()->create();

        $this->postJson('/api/levels', [
            'name' => '100 Level', 'sequence_level' => 1, 'password' => 'secret123', 'newPsd' => 'secret456',
        ], $this->headersFor($admin));

        $payload = ActivityLog::sole()->payload;
        $this->assertSame('[REDACTED]', $payload['password']);
        $this->assertSame('[REDACTED]', $payload['newPsd']);
    }

    public function test_sign_in_failed_sign_in_and_sign_out_are_logged(): void
    {
        $staff = User::factory()->create(['phone' => '08030000000', 'password' => bcrypt('correct-password')]);

        $this->postJson('/api/login', ['login' => '08030000000', 'password' => 'wrong-password'])->assertStatus(400);
        $this->postJson('/api/login', ['login' => '08099999999', 'password' => 'anything'])->assertStatus(400);
        $this->postJson('/api/login', ['login' => '08030000000', 'password' => 'correct-password'])->assertOk();

        $this->assertSame(
            ['login_failed', 'login_failed', 'login'],
            ActivityLog::orderBy('id')->pluck('event')->all()
        );
        $unknown = ActivityLog::where('event', 'login_failed')->whereNull('user_id')->sole();
        $this->assertSame('08099999999', $unknown->user_name);

        $this->getJson('/api/logout', $this->headersFor($staff))->assertOk();
        $this->assertSame('logout', ActivityLog::latest('id')->first()->event);
    }

    public function test_log_survives_deleting_the_user(): void
    {
        $admin = User::factory()->admin()->create();
        $this->postJson('/api/levels', ['name' => '100 Level', 'sequence_level' => 1], $this->headersFor($admin));

        $admin->forceDelete();

        $log = ActivityLog::sole();
        $this->assertNull($log->user_id);
        $this->assertSame($admin->name, $log->user_name);
    }

    public function test_log_can_be_filtered(): void
    {
        $admin = User::factory()->admin()->create();
        $headers = $this->headersFor($admin);
        $this->postJson('/api/levels', ['name' => '100 Level', 'sequence_level' => 1], $headers);
        $level = Level::sole();
        $this->deleteJson("/api/levels/{$level->id}", [], $headers);

        $this->getJson('/api/activity-logs?event=delete', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data.item_list')
            ->assertJsonPath('data.item_list.0.event', 'delete');

        $this->getJson('/api/activity-logs/filters', $headers)
            ->assertOk()
            ->assertJsonPath('data.modules', ['Levels']);
    }

    public function test_staff_without_permission_cannot_view_the_log(): void
    {
        $staff = User::factory()->create(['change_psd' => true]);

        $this->getJson('/api/activity-logs', $this->headersFor($staff))->assertStatus(400);
    }
}
