<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Content;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_review_remains_accessible_from_content_planning_without_sidebar_menu(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'status' => ContentStatus::ForReview,
        ]);

        $this->assertArrayNotHasKey('review', UserRole::ContentPlanner->menu());
        $this->actingAs($planner)->get(route('content-planning.index', ['status' => ContentStatus::ForReview->value]))
            ->assertOk()
            ->assertSee($content->title)
            ->assertSee('href="'.route('content-planning.show', $content).'"', false)
            ->assertDontSee('href="'.route('content-planning.review').'"', false);
        $this->get(route('content-planning.show', $content))
            ->assertOk()
            ->assertSee('href="'.route('content-planning.show', $content).'?tab=review"', false)
            ->assertDontSee('id="reviewForm"', false);
        $this->get(route('content-planning.show', ['content' => $content, 'tab' => 'review']))
            ->assertOk()->assertSee('id="reviewForm"', false);
        $this->get(route('content-planning.review.show', $content))
            ->assertOk()->assertViewHas('page', 'content-planning');
        $this->get(route('content-planning.review'))
            ->assertOk()->assertSee($content->title)->assertViewHas('page', 'content-planning');
    }

    public function test_review_controls_are_visible_on_both_planner_pages(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'section' => 'Campus',
            'status' => ContentStatus::ForReview,
        ]);

        foreach (['content-planning.show', 'content-planning.review.show'] as $route) {
            $this->actingAs($planner)->get(route($route, $content))
                ->assertOk()
                ->assertSee('name="revision_notes"', false)
                ->assertSee('name="review_timestamp"', false)
                ->assertSee('value="revise"', false)
                ->assertSee('value="approve"', false);
        }
    }

    public function test_revision_pages_explain_why_review_controls_are_hidden(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'section' => 'Campus',
            'status' => ContentStatus::Revision,
        ]);

        foreach (['content-planning.show', 'content-planning.review.show'] as $route) {
            $this->actingAs($planner)->get(route($route, $content))
                ->assertOk()
                ->assertSee('Menunggu Hasil Revisi')
                ->assertDontSee('id="reviewForm"', false);
        }
    }

    public function test_content_planner_can_approve_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'editor_id' => $editor->id,
            'status' => ContentStatus::ForReview,
        ]);

        $this->actingAs($planner)->post(route('content-planning.review.decision', $content), [
            'decision' => 'approve',
        ])->assertRedirect(route('content-planning.review'));

        $content->refresh();
        $this->assertSame(ContentStatus::Done, $content->status);
        $this->assertNull($content->revision_notes);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $editor->id,
        ]);
    }

    public function test_content_planner_can_request_revision(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'editor_id' => $editor->id,
            'status' => ContentStatus::ForReview,
        ]);

        $this->actingAs($planner)->post(route('content-planning.review.decision', $content), [
            'decision' => 'revise',
            'revision_notes' => 'Please improve the audio quality.',
        ])->assertRedirect(route('content-planning.review'));

        $content->refresh();
        $this->assertSame(ContentStatus::Revision, $content->status);
        $this->assertSame('Please improve the audio quality.', $content->revision_notes);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $editor->id,
        ]);
    }

    public function test_revision_notes_required_when_requesting_revision(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'status' => ContentStatus::ForReview,
        ]);

        $this->actingAs($planner)->post(route('content-planning.review.decision', $content), [
            'decision' => 'revise',
            'revision_notes' => '',
        ])->assertSessionHasErrors('revision_notes');
    }

    public function test_content_planner_cannot_review_other_planner_content(): void
    {
        $planner1 = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $planner2 = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create([
            'planner_id' => $planner1->id,
            'status' => ContentStatus::ForReview,
        ]);

        $this->actingAs($planner2)->post(route('content-planning.review.decision', $content), [
            'decision' => 'approve',
        ])->assertForbidden();
    }

    public function test_only_for_review_status_can_be_reviewed(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'status' => ContentStatus::Revision,
        ]);

        $this->actingAs($planner)->post(route('content-planning.review.decision', $content), [
            'decision' => 'approve',
        ])->assertStatus(422);
    }

    public function test_review_list_shows_only_own_content_with_for_review_or_revision_status(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $otherPlanner = User::factory()->create(['role' => UserRole::ContentPlanner]);

        $ownForReview = Content::factory()->create([
            'planner_id' => $planner->id,
            'status' => ContentStatus::ForReview,
        ]);
        $ownRevision = Content::factory()->create([
            'planner_id' => $planner->id,
            'status' => ContentStatus::Revision,
        ]);
        $ownOnProgress = Content::factory()->create([
            'planner_id' => $planner->id,
            'status' => ContentStatus::OnProgress,
        ]);
        $otherForReview = Content::factory()->create([
            'planner_id' => $otherPlanner->id,
            'status' => ContentStatus::ForReview,
        ]);

        $response = $this->actingAs($planner)->get(route('content-planning.review'));

        $response->assertSee($ownForReview->content_code);
        $response->assertSee($ownRevision->content_code);
        $response->assertDontSee($ownOnProgress->content_code);
        $response->assertDontSee($otherForReview->content_code);
    }

    public function test_editor_cannot_access_review_endpoints(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create([
            'editor_id' => $editor->id,
            'status' => ContentStatus::ForReview,
        ]);

        $this->actingAs($editor)->get(route('content-planning.review'))->assertForbidden();
        $this->actingAs($editor)->get(route('content-planning.review.show', $content))->assertForbidden();
    }
}
