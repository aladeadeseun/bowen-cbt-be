<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_answers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_attempt_id')
                ->constrained();
                
            $table->foreignId('question_id')
                ->constrained();
                
            $table->foreignUuid('question_option_id')
                ->nullable()
                ->constrained("question_options");

            

            $table->text('answer_text')->nullable();

            $table->boolean('is_correct')->nullable();

            $table->decimal('mark_awarded', 8, 2)->default(0);

            $table->dateTime('answered_at')->nullable();

            $table->timestamps();

            $table->unique([
                'exam_attempt_id',
                'question_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_answers');
    }
};