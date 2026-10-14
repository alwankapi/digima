<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ActivityLog> */
class ActivityLogFactory extends Factory
{
    protected $model = ActivityLog::class;

    public function definition(): array
    {
        return ['actor_id' => User::factory(), 'action' => 'updated', 'subject_type' => 'user', 'subject_id' => 1, 'properties' => []];
    }
}
