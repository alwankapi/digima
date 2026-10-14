<?php

namespace Database\Factories;

use App\Models\Campus;
use App\Models\Talent;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Talent> */
class TalentFactory extends Factory
{
    protected $model = Talent::class;

    public function definition(): array
    {
        return ['name' => fake()->name(), 'campus_id' => Campus::factory()];
    }
}
