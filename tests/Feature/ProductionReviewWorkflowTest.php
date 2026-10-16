<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Content;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductionReviewWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function content(array $attributes = []): Content
    {
        return Content::factory()->create(array_merge([
            'planner_id' => User::factory()->create(['role' => UserRole::ContentPlanner])->id,
            'editor_id' => User::factory()->create(['role' => UserRole::Editor])->id,
            'status' => ContentStatus::OnProgress,
            'asset_link' => 'https://drive.google.com/drive/folders/qa-folder',
        ], $attributes));
    }

    public function test_saved_results_revision_resubmission_and_empty_approve_preserve_history(): void
    {
        $content = $this->content();
        $this->actingAs($content->editor)->patch(route('my-tasks.update', $content), [
            'production_location' => 'Hasil Produksi/video-final.mp4',
            'production_uploaded' => '1',
            'production_notes' => 'Audio sudah dibersihkan.',
            'production_result_url' => 'https://drive.google.com/file/d/final/view',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('my-tasks.submit-review', $content))->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($content->planner)->get(route('content-planning.review.show', $content))
            ->assertOk()->assertSee($content->asset_link)->assertSee('Hasil Produksi/video-final.mp4')
            ->assertSee('Audio sudah dibersihkan.')->assertSee($content->editor->name)->assertSee('Buka Folder Asset')->assertSee('src="https://drive.google.com/file/d/final/preview"', false);
        $this->post(route('content-planning.review.decision', $content), [
            'decision' => 'revise', 'revision_notes' => 'Perbaiki audio dan logo kanan bawah.', 'review_timestamp' => '00:01:25',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertFalse($content->fresh()->production_uploaded);
        $this->actingAs($content->editor)->get(route('my-tasks.show', $content))
            ->assertOk()->assertSee('Perbaiki audio dan logo kanan bawah.')->assertSee('00:01:25');
        $this->get(route('my-tasks.edit', $content))->assertOk()->assertSee('Perbaiki audio dan logo kanan bawah.');
        $this->postJson(route('my-tasks.submit-review', $content))->assertUnprocessable();
        $this->patch(route('my-tasks.update', $content), ['production_uploaded' => true])->assertRedirect();
        $this->get(route('my-tasks.show', $content))
            ->assertOk()
            ->assertSee('id="submit-review-form"', false)
            ->assertDontSee('onsubmit=', false);
        $this->post(route('my-tasks.submit-review', $content))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Konten berhasil dikirim ke review.')
            ->assertRedirect(route('my-tasks.show', $content));
        $this->assertSame(ContentStatus::ForReview, $content->fresh()->status);
        $this->actingAs($content->planner)->post(route('content-planning.review.decision', $content), [
            'decision' => 'approve', 'revision_notes' => '', 'review_timestamp' => '',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(ContentStatus::Approved, $content->fresh()->status);
        $this->assertSame($content->asset_link, $content->fresh()->asset_link);
        $history = $content->reviewHistory()->whereIn('action', ['approved_content', 'requested_revision'])->get();
        $this->assertCount(2, $history);
        $this->assertSame('Perbaiki audio dan logo kanan bawah.', $history[0]->properties['comment']);
        $this->assertSame('00:01:25', $history[0]->properties['timestamp']);
        $this->assertSame($content->planner_id, $history[0]->actor_id);
        $this->actingAs($content->editor)->get(route('my-tasks.show', $content))->assertSee('Perbaiki audio dan logo kanan bawah.');
    }

    public function test_other_planner_cannot_see_or_review_results(): void
    {
        $content = $this->content(['status' => ContentStatus::ForReview]);
        $other = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $this->actingAs($other)->get(route('content-planning.review.show', $content))->assertForbidden();
        $this->post(route('content-planning.review.decision', $content), ['decision' => 'approve'])->assertForbidden();
        $this->assertSame(ContentStatus::ForReview, $content->fresh()->status);
    }

    public function test_legacy_revision_comment_survives_approval(): void
    {
        $content = $this->content(['status' => ContentStatus::ForReview, 'revision_notes' => 'Catatan lama jangan hilang.']);
        $this->actingAs($content->planner)->post(route('content-planning.review.decision', $content), [
            'decision' => 'approve', 'revision_notes' => '',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertCount(2, $content->reviewHistory()->get());
        $this->actingAs($content->editor)->get(route('my-tasks.show', $content))->assertOk()->assertSee('Catatan lama jangan hilang.');
    }

    public static function incompleteResults(): array
    {
        return [
            'no upload' => [['production_location' => 'Hasil Produksi/final.mp4']],
            'no location' => [['production_uploaded' => true]],
            'blank location' => [['production_uploaded' => true, 'production_location' => '  ']],
            'wrong host' => [['production_uploaded' => true, 'production_location' => 'final.mp4', 'asset_link' => 'https://drive.google.com.evil.test/drive/folders/abc']],
            'file not folder' => [['production_uploaded' => true, 'production_location' => 'final.mp4', 'asset_link' => 'https://drive.google.com/file/d/abc/view']],
        ];
    }

    #[DataProvider('incompleteResults')]
    public function test_incomplete_results_do_not_transition_or_notify(array $attributes): void
    {
        $content = $this->content($attributes);
        $this->actingAs($content->editor)->postJson(route('my-tasks.submit-review', $content))
            ->assertUnprocessable()->assertJsonValidationErrors('production_location');
        $this->assertSame(ContentStatus::OnProgress, $content->fresh()->status);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public static function invalidReviewPayloads(): array
    {
        return [
            'blank revision' => [['decision' => 'revise', 'revision_notes' => '   '], 'revision_notes'],
            'array comment' => [['decision' => 'approve', 'revision_notes' => ['bad']], 'revision_notes'],
            'boolean comment' => [['decision' => 'approve', 'revision_notes' => true], 'revision_notes'],
            'invalid decision' => [['decision' => 'invalid'], 'decision'],
            'array decision' => [['decision' => ['approve']], 'decision'],
            'bad timestamp' => [['decision' => 'revise', 'revision_notes' => 'Audio', 'review_timestamp' => '01:70'], 'review_timestamp'],
        ];
    }

    #[DataProvider('invalidReviewPayloads')]
    public function test_invalid_review_payload_has_readable_errors_and_preserves_status(array $payload, string $field): void
    {
        $content = $this->content(['status' => ContentStatus::ForReview]);
        $response = $this->actingAs($content->planner)->postJson(route('content-planning.review.decision', $content), $payload);
        $response->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertStringNotContainsString('validation.', $response->getContent());
        $this->assertSame(ContentStatus::ForReview, $content->fresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_editor_cannot_overwrite_planner_asset_link(): void
    {
        $content = $this->content();
        $this->actingAs($content->editor)->patchJson(route('my-tasks.update', $content), [
            'asset_link' => 'https://drive.google.com/drive/folders/other-folder',
        ])->assertUnprocessable()->assertJsonValidationErrors('asset_link');
        $this->assertSame($content->asset_link, $content->fresh()->asset_link);
        $this->patchJson(route('my-tasks.update', $content), ['asset_link' => null, 'production_notes' => 'Catatan baru'])
            ->assertRedirect();
        $this->assertSame($content->asset_link, $content->fresh()->asset_link);
    }
}
