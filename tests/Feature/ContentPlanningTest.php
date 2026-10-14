<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Platform;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentPlanningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_content_planner_can_create_and_only_see_own_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $otherPlanner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $campus = Campus::factory()->create();
        $pillar = ContentPillar::factory()->create();
        $type = ContentType::factory()->create();
        $platform = Platform::factory()->create();
        $other = Content::factory()->create(['planner_id' => $otherPlanner->id]);

        $this->actingAs($planner)->post(route('content-planning.store'), ['title' => 'Tema konten kampus', 'campus_id' => $campus->id, 'section' => 'DIGIMA', 'content_pillar_id' => $pillar->id, 'content_type_id' => $type->id, 'platforms' => [$platform->id], 'draft_date' => now()->toDateString(), 'production_deadline' => now()->addWeek()->toDateString(), 'is_priority' => true])->assertRedirect(route('content-planning.index'));
        $content = Content::where('title', 'Tema konten kampus')->sole();
        $this->assertSame($planner->id, $content->planner_id);
        $this->assertTrue($content->is_priority);
        $this->assertTrue($content->platforms->contains($platform));
        $this->actingAs($planner)->get(route('content-planning.index'))->assertOk()->assertSee($content->title)->assertDontSee($other->title);
        $this->get(route('content-planning.show', $other))->assertForbidden();
    }

    public function test_non_content_planner_cannot_access_content_planning(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $this->actingAs($editor)->get(route('content-planning.index'))->assertForbidden();
    }
}
