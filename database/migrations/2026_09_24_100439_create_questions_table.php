<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('subject_id')
                ->constrained();

            $table->foreignId('creator_id')
                ->nullable()
                ->constrained("users", "id");

            $table->text('question');

            /**
             * ['multiple_choice','true_false',]
             */
            $table->string('type',20)->default('multiple_choice');

            $table->decimal('default_mark', 8, 2)->default(1);

            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};