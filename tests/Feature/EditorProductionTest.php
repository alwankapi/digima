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

    public function test_editor_can_update_production_data_on_own_content(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'editor_id' => $editor->id,
            'status' => ContentStatus::OnProgress,
            'asset_link' => 'https://drive.google.com/drive/folders/test123',
        ]);

        $this->actingAs($editor)->patch(route('my-tasks.update', $content), [
            'production_location' => 'Hasil Produksi/video-final.mp4',
            'production_result_url' => 'https://drive.google.com/file/d/final/view',
            'production_uploaded' => true,
            'shooting_date' => '2026-10-15',
            'production_notes' => 'Shooting completed successfully.',
        ])->assertRedirect(route('my-tasks.show', $content));

        $content->refresh();
        $this->assertSame('Hasil Produksi/video-final.mp4', $content->production_location);
        $this->assertSame('2026-10-15', $content->shooting_date->format('Y-m-d'));
        $this->assertSame('Shooting completed successfully.', $content->production_notes);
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

    public function test_editor_cannot_submit_without_valid_asset_link(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'editor_id' => $editor->id,
            'status' => ContentStatus::OnProgress,
            'asset_link' => null,
        ]);

        $this->actingAs($editor)->post(route('my-tasks.submit-review', $content))
            ->assertSessionHasErrors('production_location');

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
