<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_credentials', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('student_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('username')->unique();

            $table->string('password');

            $table->boolean('is_active')->default(true);

            $table->dateTime('expires_at')->nullable();

            $table->unsignedInteger('login_attempts')->default(0);

            $table->dateTime('last_login_at')->nullable();

            $table->timestamps();

            $table->unique([
                'exam_id',
                'student_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_credentials');
    }
};