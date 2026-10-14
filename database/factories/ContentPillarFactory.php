<?php

namespace Database\Factories;

use App\Models\ContentPillar;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ContentPillar> */
class ContentPillarFactory extends Factory
{
    protected $model = ContentPillar::class;

    public function definition(): array
    {
        return ['name' => fake()->unique()->word()];
    }
}
