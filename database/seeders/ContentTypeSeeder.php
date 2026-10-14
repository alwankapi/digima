<?php

namespace Database\Seeders;

use App\Models\ContentType;
use Illuminate\Database\Seeder;

class ContentTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Reels', 'Story', 'Carousel', 'Feed', 'Flyer'] as $name) {
            ContentType::firstOrCreate(['name' => $name]);
        }
    }
}
