<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // History of backups and restores. Never included in a backup, so a restore keeps the history.
        Schema::create('backups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 20);   // manual | scheduled | pre_restore | uploaded | restore
            $table->string('status', 20); // running | completed | failed
            $table->string('file_name')->nullable();
            $table->string('file_path')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('checksum', 64)->nullable();
            $table->json('summary')->nullable();
            $table->uuid('source_backup_id')->nullable(); // for a restore: the backup that was restored
            $table->text('error')->nullable();
            // no foreign key: a restore replaces the users table, and the history must survive it
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('created_by_name')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'status']);
        });

        // Single-row schedule for automatic backups.
        Schema::create('backup_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->string('frequency', 10)->default('daily'); // daily | weekly
            $table->string('time', 5)->default('02:00');      // HH:MM, app timezone
            $table->unsignedTinyInteger('day_of_week')->default(1); // 0 = Sunday, for weekly
            $table->unsignedSmallInteger('keep_last')->default(7);  // automatic backups to keep
            $table->timestamp('schedule_from')->nullable();
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_settings');
        Schema::dropIfExists('backups');
    }
};
