<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_access_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('student_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('ip_address', 45);

            $table->string('user_agent')->nullable();

            /**
             * ['login_attempt','login_success','login_failed','ip_rejected',
             * 'exam_started','exam_resumed','exam_submitted','exam_expired','logout',
             * 're_permission',]
             */
            $table->string('event', 50);

            $table->text('details')->nullable();

            $table->timestamps();

            $table->index([
                'exam_id',
                'student_id',
            ]);

            $table->index('ip_address');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_access_logs');
    }
};