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

            $table->foreignId('class_id')
                ->constrained();

            $table->foreignId('subject_id')
                ->constrained();

            $table->foreignId('exam_type_id')
                ->constrained("exam_types");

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
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};