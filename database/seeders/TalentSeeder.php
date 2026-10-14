<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\Talent;
use Illuminate\Database\Seeder;

class TalentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['UBSI' => ['Aulia Pratama'], 'UNM' => ['Nadia Putri'], 'CU' => ['Raka Saputra']] as $code => $names) {
            $campus = Campus::where('code', $code)->first();
            if ($campus === null) {
                continue;
            }
            foreach ($names as $name) {
                Talent::firstOrCreate(['name' => $name, 'campus_id' => $campus->id]);
            }
        }
    }
}
