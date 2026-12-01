<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Unit;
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

        $members = Member::factory(9)->create();

        $unit = Unit::create([
            'name' => 'Regione Lazio',
            'description' => 'Unit di esempio per lo sviluppo locale.',
        ]);

        $area = $unit->areas()->create([
            'name' => 'Sanità',
            'description' => 'Area di esempio per lo sviluppo locale.',
            'quorum_percent' => 10,
        ]);

        $area->members()->attach(
            $members->pluck('id')->mapWithKeys(fn ($id) => [$id => ['joined_at' => now()]])
        );
    }
}
