<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->id();

            $table->string('name'); // JSS 1
            $table->string('code')->unique(); // JSS1

            /**
             * ['JSS','SS',]
             */
            $table->string('section', 20);

            $table->unsignedTinyInteger('level_order');
            // 1 = JSS1, 2 = JSS2, ... 6 = SS3

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classes');
    }
};