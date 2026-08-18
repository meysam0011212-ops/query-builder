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
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Meysam',
        //     'email' => 'meysam0011212@gmail.com',
        //     'password' => '12345678',
        // ]);

        User::factory()->create([
            'name' => 'Maryam',
            'email' => 'maryam81.2015m2@gmail.com',
            'password' => '12345678',
        ]);
    }
}
