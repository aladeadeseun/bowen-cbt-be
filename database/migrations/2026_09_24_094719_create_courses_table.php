<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();

            $table->string('code', 20)->unique(); // ANA 201
            $table->string('title')->index(); // Gross Anatomy I

            $table->foreignId('level_id')->constrained();

            // 1 = first semester, 2 = second semester (see App\Enums\Semester)
            $table->unsignedTinyInteger('semester')->index();

            $table->unsignedTinyInteger('units')->default(0);

            $table->softDeletes();
            $table->timestamps();
        });

        // A course can be shared by several departments (e.g. GST, Anatomy for MBBS & Nursing)
        Schema::create('course_department', function (Blueprint $table) {
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();

            $table->primary(['course_id', 'department_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_department');
        Schema::dropIfExists('courses');
    }
};
