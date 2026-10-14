<?php

namespace Database\Factories;

use App\ContentStatus;
use App\Models\Campus;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Content> */
class ContentFactory extends Factory
{
    protected $model = Content::class;

    public function definition(): array
    {
        return ['content_code' => 'CNT-'.fake()->unique()->numerify('########'), 'title' => fake()->sentence(3), 'campus_id' => Campus::factory(), 'section' => 'DIGIMA', 'content_pillar_id' => ContentPillar::factory(), 'content_type_id' => ContentType::factory(), 'planner_id' => User::factory(), 'draft_date' => now(), 'production_deadline' => now()->addWeek(), 'status' => ContentStatus::ToDo, 'is_priority' => false];
    }
}
