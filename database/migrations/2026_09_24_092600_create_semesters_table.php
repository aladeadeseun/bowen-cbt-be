<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('semesters', function (Blueprint $table) {
            $table->id();

            $table->string('name')->unique(); // First Semester

            // Ordering within a session: First = 1, Second = 2, ...
            $table->unsignedTinyInteger('sequence')->unique();
            // regular: courses are taught in it; resit (e.g. ERP): exams for courses from any semester
            $table->string('type', 20)->default('regular');

            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('semesters');
    }
};
