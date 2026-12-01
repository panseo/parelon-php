<?php

namespace Database\Seeders;

use App\Models\Member;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Member::factory()->admin()->create([
            'name' => 'Admin',
            'surname' => 'PARELON',
            'email' => 'admin@parelon.test',
        ]);

        Member::factory(9)->create();
    }
}
