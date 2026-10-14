<?php

namespace Database\Seeders;

use App\Models\ContentPillar;
use Illuminate\Database\Seeder;

class ContentPillarSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Lifestyle', 'Education', 'Promotion', 'Inspiration'] as $name) {
            ContentPillar::firstOrCreate(['name' => $name]);
        }
    }
}
