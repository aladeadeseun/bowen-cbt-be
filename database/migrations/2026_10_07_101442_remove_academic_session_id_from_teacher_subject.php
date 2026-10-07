<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_subject_assignments', function (Blueprint $table) {
            // Drop the foreign key constraint first (adjust name if it differs from Laravel convention)
            $table->dropForeign(['academic_session_id']);
            
            // Drop the column
            $table->dropColumn('academic_session_id');
        });
    }

    public function down(): void
    {
        Schema::table('teacher_subject_assignments', function (Blueprint $table) {
            // Re-add the column and foreign key constraint if rolling back
            $table->foreignId('academic_session_id')->nullable()->constrained('academic_sessions')->nullOnDelete();
        });
    }
};
