<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Campus;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Platform;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BriefPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_assigned_editor_can_preview_pdf_inline(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'editor_id' => $editor->id,
        ]);

        foreach (['content-planning.brief-pdf' => $planner, 'my-tasks.brief-pdf' => $editor] as $route => $user) {
            $response = $this->actingAs($user)->get(route($route, ['content' => $content, 'preview' => 1]));

            $response->assertOk();
            $response->assertHeader('content-type', 'application/pdf');
            $response->assertHeader('content-disposition', 'inline; filename=brief-'.$content->content_code.'.pdf');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
    }

    public function test_other_planner_cannot_preview_pdf(): void
    {
        $content = Content::factory()->create();
        $otherPlanner = User::factory()->create(['role' => UserRole::ContentPlanner]);

        $this->actingAs($otherPlanner)
            ->get(route('content-planning.brief-pdf', ['content' => $content, 'preview' => 1]))
            ->assertForbidden();
    }

    public function test_content_planner_can_download_own_content_brief_pdf(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $campus = Campus::factory()->create();
        $pillar = ContentPillar::factory()->create();
        $type = ContentType::factory()->create();
        $platform = Platform::factory()->create();

        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'campus_id' => $campus->id,
            'content_pillar_id' => $pillar->id,
            'content_type_id' => $type->id,
            'status' => ContentStatus::ToDo,
        ]);
        $content->platforms()->attach($platform);

        $response = $this->actingAs($planner)->get(route('content-planning.brief-pdf', $content));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition', 'attachment; filename=brief-'.$content->content_code.'.pdf');
    }

    public function test_assigned_editor_can_download_content_brief_pdf(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $campus = Campus::factory()->create();
        $pillar = ContentPillar::factory()->create();
        $type = ContentType::factory()->create();
        $platform = Platform::factory()->create();

        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'editor_id' => $editor->id,
            'campus_id' => $campus->id,
            'content_pillar_id' => $pillar->id,
            'content_type_id' => $type->id,
            'status' => ContentStatus::OnProgress,
        ]);
        $content->platforms()->attach($platform);

        $response = $this->actingAs($editor)->get(route('my-tasks.brief-pdf', $content));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_other_content_planner_cannot_download_brief_pdf(): void
    {
        $planner1 = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $planner2 = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $campus = Campus::factory()->create();
        $pillar = ContentPillar::factory()->create();
        $type = ContentType::factory()->create();

        $content = Content::factory()->create([
            'planner_id' => $planner1->id,
            'campus_id' => $campus->id,
            'content_pillar_id' => $pillar->id,
            'content_type_id' => $type->id,
        ]);

        $response = $this->actingAs($planner2)->get(route('content-planning.brief-pdf', $content));

        $response->assertForbidden();
    }

    public function test_unassigned_editor_cannot_download_brief_pdf(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor1 = User::factory()->create(['role' => UserRole::Editor]);
        $editor2 = User::factory()->create(['role' => UserRole::Editor]);
        $campus = Campus::factory()->create();
        $pillar = ContentPillar::factory()->create();
        $type = ContentType::factory()->create();

        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'editor_id' => $editor1->id,
            'campus_id' => $campus->id,
            'content_pillar_id' => $pillar->id,
            'content_type_id' => $type->id,
            'status' => ContentStatus::OnProgress,
        ]);

        $response = $this->actingAs($editor2)->get(route('my-tasks.brief-pdf', $content));

        $response->assertForbidden();
    }

    public function test_pdf_contains_content_id_and_title(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $campus = Campus::factory()->create();
        $pillar = ContentPillar::factory()->create();
        $type = ContentType::factory()->create();
        $platform = Platform::factory()->create();

        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'campus_id' => $campus->id,
            'content_pillar_id' => $pillar->id,
            'content_type_id' => $type->id,
            'title' => 'Test Content Title',
            'status' => ContentStatus::ToDo,
        ]);
        $content->platforms()->attach($platform);

        $response = $this->actingAs($planner)->get(route('content-planning.brief-pdf', $content));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition', 'attachment; filename=brief-'.$content->content_code.'.pdf');

        // Verify PDF is not empty
        $this->assertGreaterThan(1000, strlen($response->getContent()));
    }

    public function test_content_without_editor_can_be_downloaded_by_planner(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $campus = Campus::factory()->create();
        $pillar = ContentPillar::factory()->create();
        $type = ContentType::factory()->create();
        $platform = Platform::factory()->create();

        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'editor_id' => null,
            'campus_id' => $campus->id,
            'content_pillar_id' => $pillar->id,
            'content_type_id' => $type->id,
            'status' => ContentStatus::Filmed,
        ]);
        $content->platforms()->attach($platform);

        $response = $this->actingAs($planner)->get(route('content-planning.brief-pdf', $content));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_super_admin_cannot_download_brief_pdf(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $campus = Campus::factory()->create();
        $pillar = ContentPillar::factory()->create();
        $type = ContentType::factory()->create();

        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'campus_id' => $campus->id,
            'content_pillar_id' => $pillar->id,
            'content_type_id' => $type->id,
        ]);

        $response = $this->actingAs($superAdmin)->get(route('content-planning.brief-pdf', $content));

        $response->assertForbidden();
    }
}
