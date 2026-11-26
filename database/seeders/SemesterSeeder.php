<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SemesterSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([1 => 'FIRST SEMESTER', 2 => 'SECOND SEMESTER'] as $sequence => $name) {
            DB::table('semesters')->updateOrInsert(
                ['sequence' => $sequence],
                ['name' => $name, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
