<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Content;
use App\Models\Platform;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentPublicationLinksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_planner_editor_and_super_admin_can_see_all_publication_links(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $uploader = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id, 'editor_id' => $editor->id, 'status' => ContentStatus::Uploaded,
        ]);
        $instagram = Platform::factory()->create(['name' => 'Instagram']);
        $youtube = Platform::factory()->create(['name' => 'YouTube']);
        foreach ([
            [$instagram, 'https://www.instagram.com/p/first/'],
            [$instagram, 'https://www.instagram.com/p/second/'],
            [$youtube, 'https://www.youtube.com/watch?v=published'],
        ] as [$platform, $link]) {
            $content->linkUploads()->create([
                'platform_id' => $platform->id, 'link' => $link, 'uploaded_by' => $uploader->id,
            ]);
        }
        $other = Content::factory()->create();
        $other->linkUploads()->create([
            'platform_id' => $instagram->id, 'link' => 'https://www.instagram.com/p/private/', 'uploaded_by' => $uploader->id,
        ]);

        foreach ([[$planner, 'content-planning.show'], [$editor, 'my-tasks.show'], [$admin, 'super-admin.content-planning.show']] as [$user, $route]) {
            $this->actingAs($user)->get(route($route, $content))->assertOk()
                ->assertSee('Link Publikasi')->assertSee('Instagram')->assertSee('YouTube')
                ->assertSee('href="https://www.instagram.com/p/first/"', false)
                ->assertSee('href="https://www.instagram.com/p/second/"', false)
                ->assertSee('href="https://www.youtube.com/watch?v=published"', false)
                ->assertSee('rel="noopener noreferrer"', false)
                ->assertDontSee('https://www.instagram.com/p/private/');
        }
    }

    public function test_detail_shows_empty_publication_state(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'editor_id' => $editor->id]);

        foreach ([[$planner, 'content-planning.show'], [$editor, 'my-tasks.show']] as [$user, $route]) {
            $this->actingAs($user)->get(route($route, $content))->assertOk()->assertSee('Belum ada link publikasi.');
        }
    }

    public function test_unsafe_publication_links_are_not_clickable(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create(['editor_id' => $editor->id]);
        $platform = Platform::factory()->create(['name' => '<script>alert(1)</script>']);
        $content->linkUploads()->create([
            'platform_id' => $platform->id, 'link' => 'javascript:alert(1)', 'uploaded_by' => $editor->id,
        ]);

        $this->actingAs($editor)->get(route('my-tasks.show', $content))->assertOk()
            ->assertSee('Link publikasi tidak valid.')->assertSee($platform->name)
            ->assertDontSee('href="javascript:', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_other_editor_and_planner_cannot_access_content_publication_links(): void
    {
        $content = Content::factory()->create();

        $this->actingAs(User::factory()->create(['role' => UserRole::Editor]))
            ->get(route('my-tasks.show', $content))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::ContentPlanner]))
            ->get(route('content-planning.show', $content))->assertForbidden();
    }
}
