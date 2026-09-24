<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_subject_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('teacher_id')
                ->constrained('users');

            $table->foreignId('subject_id')
                ->constrained();

            $table->foreignId('class_id')
                ->constrained();

            $table->foreignId('academic_session_id')
                ->constrained();

            $table->boolean('can_create_questions')->default(true);
            $table->boolean('can_edit_questions')->default(true);

            $table->timestamps();

            $table->unique([
                'teacher_id',
                'subject_id',
                'class_id',
                'academic_session_id',
            ], "teach_subj_class_acad_sess");
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_subject_assignments');
    }
};