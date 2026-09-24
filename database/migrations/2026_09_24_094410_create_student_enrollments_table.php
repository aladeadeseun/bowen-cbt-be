<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_enrollments', function (Blueprint $table) {

            $table->id();

            $table->foreignId('student_id')
                ->constrained();

            $table->foreignId('academic_session_id')
                ->constrained();

            $table->foreignId('class_id')
                ->constrained();
                
            $table->date('enrolled_at')->nullable();

            $table->enum('status', [
                'active',
                'promoted',
                'withdrawn',
                'graduated',
                'transferred',
            ])->default('active');

            // 1. Ensure the column type matches the primary key (unsignedBigInteger)
            $table->unsignedBigInteger('promoted_from_enrollment_id')->nullable();

            // 2. Add the foreign key constraint safely
            $table->foreign('promoted_from_enrollment_id')
                ->references('id')
                ->on('student_enrollments')
                ->onDelete('set null');

            $table->timestamps();

            $table->unique([
                'student_id',
                'academic_session_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_enrollments');
    }
};