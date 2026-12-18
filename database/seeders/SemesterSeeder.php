<?php

namespace Database\Seeders;

use App\Enums\SemesterTypeEnum;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SemesterSeeder extends Seeder
{
    public function run(): void
    {
        $semesters = [
            1 => ['FIRST SEMESTER', SemesterTypeEnum::REGULAR],
            2 => ['SECOND SEMESTER', SemesterTypeEnum::REGULAR],
            3 => ['ERP', SemesterTypeEnum::RESIT],
        ];

        foreach ($semesters as $sequence => [$name, $type]) {
            DB::table('semesters')->updateOrInsert(
                ['sequence' => $sequence],
                ['name' => $name, 'type' => $type->value, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
