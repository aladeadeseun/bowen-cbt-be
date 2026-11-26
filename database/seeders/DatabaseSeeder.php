<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([LevelSeeder::class, SemesterSeeder::class]);

        // User::factory(10)->create();

        // Default admin — change the password after first login.
        User::factory()->admin()->create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'phone' => '08000000000',
            'change_psd' => false,
        ]);
    }
}
