<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Content;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorProductionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_editor_can_send_only_a_result_link_directly_to_planner_review(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'editor_id' => $editor->id,
            'status' => ContentStatus::OnProgress,
            'asset_link' => null,
        ]);

        $this->actingAs($editor)->get(route('my-tasks.edit', $content))
            ->assertOk()->assertSee('name="production_result_url"', false)
            ->assertDontSee('name="production_location"', false)
            ->assertDontSee('name="production_uploaded"', false)
            ->assertDontSee('name="shooting_date"', false)
            ->assertDontSee('name="production_notes"', false);

        $this->actingAs($editor)->patch(route('my-tasks.update', $content), [
            'production_result_url' => 'https://drive.google.com/file/d/final/view',
        ])->assertRedirect(route('my-tasks.show', $content))->assertSessionHasNoErrors();

        $content->refresh();
        $this->assertSame(ContentStatus::ForReview, $content->status);
        $this->assertSame('https://drive.google.com/file/d/final/view', $content->production_result_url);
        $this->assertNull($content->production_location);
        $this->assertNull($content->asset_link);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $planner->id]);
        $this->assertSame(1, $content->reviewHistory()->where('action', 'submitted_for_review')->count());

        $this->patch(route('my-tasks.update', $content), [
            'production_result_url' => 'https://drive.google.com/file/d/duplicate/view',
        ])->assertForbidden();
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame('https://drive.google.com/file/d/final/view', $content->fresh()->production_result_url);

        $this->actingAs($planner)->get(route('content-planning.review'))
            ->assertOk()->assertViewHas('contents', fn ($contents) => $contents->contains('id', $content->id));
        $this->get(route('content-planning.review.show', $content))
            ->assertOk()->assertSee('src="https://drive.google.com/file/d/final/preview"', false);
    }

    public function test_submission_comment_is_saved_and_visible_to_editor_and_planner(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'editor_id' => $editor->id,
            'status' => ContentStatus::OnProgress,
        ]);
        $comment = 'Audio sudah diperbaiki. <script>alert(1)</script>';

        $this->actingAs($editor)->get(route('my-tasks.edit', $content))
            ->assertOk()->assertSee('name="comment"', false);
        $this->patch(route('my-tasks.update', $content), [
            'production_result_url' => 'https://drive.google.com/file/d/final/view',
            'comment' => $comment,
        ])->assertRedirect(route('my-tasks.show', $content))->assertSessionHasNoErrors();

        $this->assertSame($comment, $content->reviewHistory()->sole()->properties['comment']);
        $this->assertSame(ContentStatus::ForReview, $content->fresh()->status);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $planner->id]);
        foreach (['review', 'history'] as $tab) {
            $this->get(route('my-tasks.show', ['content' => $content, 'tab' => $tab]))
                ->assertOk()->assertSee($comment)->assertDontSee('<script>alert(1)</script>', false);
            $this->actingAs($planner)->get(route('content-planning.show', ['content' => $content, 'tab' => $tab]))
                ->assertOk()->assertSee($comment)->assertDontSee('<script>alert(1)</script>', false);
            $this->actingAs($editor);
        }
    }

    public function test_editor_can_include_comment_when_resubmitting_existing_result(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create([
            'editor_id' => $editor->id,
            'status' => ContentStatus::Revision,
            'production_result_url' => 'https://drive.google.com/file/d/revised/view',
        ]);

        $this->actingAs($editor)->post(route('my-tasks.submit-review', $content), [
            'comment' => 'Revisi warna selesai.',
        ])->assertRedirect(route('my-tasks.show', $content))->assertSessionHasNoErrors();

        $this->assertSame('Revisi warna selesai.', $content->reviewHistory()->sole()->properties['comment']);
        $this->assertSame(ContentStatus::ForReview, $content->fresh()->status);
    }

    public function test_invalid_comments_do_not_change_content_or_send_notifications(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create([
            'editor_id' => $editor->id,
            'status' => ContentStatus::OnProgress,
            'production_result_url' => 'https://drive.google.com/file/d/original/view',
        ]);

        foreach ([['invalid'], str_repeat('a', 5001)] as $comment) {
            foreach (['my-tasks.update', 'my-tasks.submit-review'] as $route) {
                $payload = ['production_result_url' => 'https://drive.google.com/file/d/new/view', 'comment' => $comment];
                $response = $route === 'my-tasks.update'
                    ? $this->actingAs($editor)->patch(route($route, $content), $payload)
                    : $this->actingAs($editor)->post(route($route, $content), $payload);
                $response->assertSessionHasErrors([
                    'comment' => is_array($comment) ? 'Komentar harus berupa teks.' : 'Komentar maksimal 5.000 karakter.',
                ]);
            }
        }

        $this->assertSame(ContentStatus::OnProgress, $content->fresh()->status);
        $this->assertSame('https://drive.google.com/file/d/original/view', $content->fresh()->production_result_url);
        $this->assertSame(0, $content->reviewHistory()->count());
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_editor_cannot_update_other_editor_content(): void
    {
        $editor1 = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $editor2 = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'editor_id' => $editor1->id,
            'status' => ContentStatus::OnProgress,
            'asset_link' => 'https://drive.google.com/drive/folders/test123',
        ]);

        $this->actingAs($editor2)->patch(route('my-tasks.update', $content), [
            'production_location' => 'Hasil Produksi/video-final.mp4',
            'production_result_url' => 'https://drive.google.com/file/d/final/view',
            'production_uploaded' => true,
        ])->assertForbidden();
    }

    public function test_editor_can_only_edit_on_progress_or_revision_content(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'editor_id' => $editor->id,
            'status' => ContentStatus::ForReview,
        ]);

        $this->actingAs($editor)->patch(route('my-tasks.update', $content), [
            'production_location' => 'Hasil Produksi/video-final.mp4',
            'production_result_url' => 'https://drive.google.com/file/d/final/view',
            'production_uploaded' => true,
        ])->assertForbidden();
    }

    public function test_editor_can_submit_content_with_valid_asset_link(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'editor_id' => $editor->id,
            'status' => ContentStatus::OnProgress,
            'asset_link' => 'https://drive.google.com/drive/folders/test123',
            'production_location' => 'Hasil Produksi/video-final.mp4',
            'production_result_url' => 'https://drive.google.com/file/d/final/view',
            'production_uploaded' => true,
        ]);

        $this->actingAs($editor)->post(route('my-tasks.submit-review', $content))
            ->assertRedirect(route('my-tasks.show', $content));

        $content->refresh();
        $this->assertSame(ContentStatus::ForReview, $content->status);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $planner->id,
        ]);
    }

    public function test_editor_cannot_submit_without_result_link(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'editor_id' => $editor->id,
            'status' => ContentStatus::OnProgress,
            'asset_link' => null,
        ]);

        $this->actingAs($editor)->post(route('my-tasks.submit-review', $content))
            ->assertSessionHasErrors('production_result_url');

        $content->refresh();
        $this->assertSame(ContentStatus::OnProgress, $content->status);
    }

    public function test_editor_can_resubmit_after_revision(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'editor_id' => $editor->id,
            'status' => ContentStatus::Revision,
            'asset_link' => 'https://drive.google.com/drive/folders/test123',
            'production_location' => 'Hasil Produksi/video-final.mp4',
            'production_result_url' => 'https://drive.google.com/file/d/final/view',
            'production_uploaded' => true,
            'revision_notes' => 'Please fix the audio.',
        ]);

        $this->actingAs($editor)->post(route('my-tasks.submit-review', $content))
            ->assertRedirect(route('my-tasks.show', $content));

        $content->refresh();
        $this->assertSame(ContentStatus::ForReview, $content->status);
    }

    public function test_asset_link_must_be_valid_url(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'editor_id' => $editor->id,
            'status' => ContentStatus::OnProgress,
            'asset_link' => 'https://drive.google.com/drive/folders/test123',
        ]);

        $this->actingAs($editor)->patch(route('my-tasks.update', $content), [
            'asset_link' => 'not-a-valid-url',
        ])->assertSessionHasErrors('asset_link');
    }
}
