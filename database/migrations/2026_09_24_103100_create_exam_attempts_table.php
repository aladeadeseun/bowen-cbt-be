<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_id')
                ->constrained();

            $table->foreignId('student_id')
                ->constrained();

            $table->foreignId('exam_credential_id')
                ->nullable()
                ->constrained();

            $table->unsignedInteger('attempt_number')->default(1);

            $table->dateTime('started_at')->nullable();
            $table->dateTime('submitted_at')->nullable();

            $table->dateTime('last_activity_at')->nullable();

            $table->unsignedInteger('time_remaining_seconds')->nullable();

            $table->enum('status', [
                'not_started',
                'in_progress',
                'paused',
                'submitted',
                'expired',
                'terminated',
                're_permitted',
            ])->default('not_started');

            $table->decimal('score', 10, 2)->nullable();

            $table->decimal('percentage', 5, 2)->nullable();

            $table->boolean('result_released')->default(false);

            $table->string('started_ip')->nullable();
            $table->string('submitted_ip')->nullable();

            $table->timestamps();

            $table->index([
                'exam_id',
                'student_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_attempts');
    }
};