<?php

namespace Database\Seeders;

use App\Models\Campus;
use Illuminate\Database\Seeder;

class CampusSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['UBSI', 'UNM', 'CU'] as $code) {
            Campus::firstOrCreate(['code' => $code], ['name' => $code]);
        }
    }
}
