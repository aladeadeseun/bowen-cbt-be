<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LevelSeeder extends Seeder
{
    public function run(): void
    {
        foreach (range(1, 6) as $sequence) {
            DB::table('levels')->updateOrInsert(
                ['sequence_level' => $sequence],
                ['name' => ($sequence * 100).' Level', 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
