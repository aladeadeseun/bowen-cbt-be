<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {

            $table->id();

            $table->foreignId('academic_session_id')
                ->constrained();

            $table->foreignId('course_id')
                ->constrained();

            // The semester the exam is sat in. Usually the course's own semester; in a resit
            // period (ERP) it may differ, e.g. a First Semester course re-sat in ERP.
            $table->foreignId('semester_id')
                ->constrained();

            $table->foreignId('exam_type_id')
                ->constrained('exam_types');

            $table->text('instructions')->nullable();

            $table->unsignedInteger('duration_minutes');

            $table->decimal('total_marks', 8, 2)->default(0);

            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();

            $table->boolean('randomize_questions')->default(false);
            $table->boolean('randomize_options')->default(false);

            $table->boolean('show_result_to_students')->default(false);

            $table->boolean('has_credentials')->default(false);

            $table->timestamps();

            $table->unique(['academic_session_id', 'semester_id', 'course_id', 'exam_type_id'], 'exams_session_semester_course_type_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
