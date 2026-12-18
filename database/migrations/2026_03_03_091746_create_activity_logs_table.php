<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit trail of what staff and admins do: sign-ins, changes and downloads.
 * Rows are written once and never edited; old rows are pruned (see ActivityLog::prunable).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // kept (set to null) when the account is deleted; user_name keeps who it was
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('user_type', 20)->nullable();

            $table->string('event', 40);                 // see ActivityEventEnum
            $table->string('module', 60)->nullable();    // e.g. Courses
            $table->string('action', 100)->nullable();   // permission used, e.g. create courses
            $table->string('description');               // readable summary
            $table->string('message')->nullable();       // the response message the user saw
            $table->boolean('succeeded')->default(true);
            $table->unsignedSmallInteger('status_code')->nullable();

            $table->string('method', 10)->nullable();
            $table->string('route')->nullable();         // route pattern, e.g. courses/{course}
            $table->text('url')->nullable();
            $table->json('route_params')->nullable();    // ids of the records acted on
            $table->json('payload')->nullable();         // request data, secrets redacted

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index(['module', 'created_at']);
            $table->index(['event', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
