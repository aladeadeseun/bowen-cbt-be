<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Students are added to courses by admins (no self-registration).
        // Linked through the enrollment so each assignment belongs to one academic session.
        Schema::create('student_courses', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignId('student_enrollment_id')->constrained()->cascadeOnDelete();

            $table->foreignId('course_id')->constrained();

            $table->timestamps();

            $table->unique(['student_enrollment_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_courses');
    }
};
