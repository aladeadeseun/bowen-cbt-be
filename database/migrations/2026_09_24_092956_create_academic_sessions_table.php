<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->id();

            $table->string('name'); // 2025/2026

            $table->date('starts_at');
            $table->date('ends_at');

            $table->boolean('is_current')->default(false);

            // 1 = first semester, 2 = second semester (see App\Enums\Semester)
            $table->unsignedTinyInteger('current_semester')->default(1);

            $table->timestamps();

            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_sessions');
    }
};
