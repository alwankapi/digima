<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Content;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoogleDriveProductionTest extends TestCase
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
            'asset_link' => 'https://drive.google.com/drive/folders/assets',
            'production_location' => 'Hasil Produksi/final.mp4',
            'production_uploaded' => true,
        ], $attributes));
    }

    public function test_other_planner_cannot_view_or_review_results(): void
    {
        $content = $this->content(['status' => ContentStatus::ForReview]);
        $other = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $this->actingAs($other)->get(route('content-planning.review.show', $content))->assertForbidden();
        $this->post(route('content-planning.review.decision', $content), ['decision' => 'approve'])->assertForbidden();
        $this->assertSame(ContentStatus::ForReview, $content->fresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_marcom_cannot_use_production_or_review_endpoints(): void
    {
        $content = $this->content(['section' => 'Marcom']);
        $this->actingAs($content->editor)->patch(route('my-tasks.update', $content), [
            'production_result_url' => 'https://drive.google.com/file/d/final/view',
        ])->assertForbidden();
        $this->post(route('my-tasks.submit-review', $content))->assertForbidden();
        $this->actingAs($content->planner)->get(route('content-planning.review.show', $content))->assertUnprocessable();
        $this->post(route('content-planning.review.decision', $content), ['decision' => 'approve'])->assertUnprocessable();
        $this->assertSame(ContentStatus::OnProgress, $content->fresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_legacy_unpreviewable_url_has_fallback_without_iframe(): void
    {
        $content = $this->content([
            'status' => ContentStatus::ForReview,
            'production_result_url' => 'https://drive.google.com/legacy-file',
        ]);
        $this->actingAs($content->planner)->get(route('content-planning.review.show', $content))
            ->assertOk()->assertDontSee('<iframe', false)->assertSee('Preview Tidak Tersedia')
            ->assertSee('Buka File')->assertSee($content->production_result_url);
        $content->update(['production_result_url' => 'javascript:alert(1)']);
        $this->get(route('content-planning.review.show', $content))->assertOk()
            ->assertDontSee('<iframe', false)->assertDontSee('href="javascript:', false);
    }

    public static function invalidUrls(): array
    {
        return [
            ['https://example.com/file/d/final/view'],
            ['https://drive.google.com.evil.test/file/d/final/view'],
            ['https://evil.test/?url=https://drive.google.com/file/d/final/view'],
            ['https://drive.google.com@evil.test/file/d/final/view'],
            ['https://drive.google.com/open?id[]=final'],
            ['https://drive.google.com/file/d/final%22/preview'],
            ['javascript:alert(1)'],
        ];
    }

    #[DataProvider('invalidUrls')]
    public function test_invalid_result_is_rejected_without_changing_content(string $url): void
    {
        $content = $this->content();
        $this->actingAs($content->editor)->patchJson(route('my-tasks.update', $content), [
            'production_result_url' => $url,
        ])->assertUnprocessable()->assertJsonValidationErrors('production_result_url');
        $this->assertNull($content->fresh()->production_result_url);
        $this->assertSame(ContentStatus::OnProgress, $content->fresh()->status);
    }

    public function test_missing_result_blocks_submission(): void
    {
        $content = $this->content();
        $this->actingAs($content->editor)->postJson(route('my-tasks.submit-review', $content))
            ->assertUnprocessable()->assertJsonValidationErrors('production_result_url');
        $this->assertSame(ContentStatus::OnProgress, $content->fresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_revision_and_resubmit_preserve_file_snapshots_and_safe_preview(): void
    {
        $content = $this->content();
        $first = 'https://drive.google.com/file/d/final-one/view?usp=sharing';
        $second = 'https://drive.google.com/open?id=final-two';
        foreach ([$first, $second] as $index => $url) {
            $this->actingAs($content->editor)->patch(route('my-tasks.update', $content), [
                'production_result_url' => $url,
            ])->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame($url, $content->fresh()->production_result_url);
            $this->assertSame(ContentStatus::ForReview, $content->fresh()->status);
            $preview = $index === 0 ? 'final-one' : 'final-two';
            $this->actingAs($content->planner)->get(route('content-planning.review.show', $content))
                ->assertOk()->assertSee('src="https://drive.google.com/file/d/'.$preview.'/preview"', false)
                ->assertSee($url);
            $this->post(route('content-planning.review.decision', $content), $index === 0
                ? ['decision' => 'revise', 'revision_notes' => 'Perbaiki audio', 'review_timestamp' => '01:25']
                : ['decision' => 'approve'])->assertSessionHasNoErrors()->assertRedirect();
            if ($index === 0) {
                $this->assertFalse($content->fresh()->production_uploaded);
            }
        }
        $history = $content->reviewHistory()->get();
        $this->assertSame([$first, $first, $second, $second], $history->pluck('properties.production_result_url')->all());
        $this->assertSame('Perbaiki audio', $history[1]->properties['comment']);
        $this->assertSame('01:25', $history[1]->properties['timestamp']);
        $this->assertSame(ContentStatus::Done, $content->fresh()->status);
        $this->assertSame('https://drive.google.com/drive/folders/assets', $content->fresh()->asset_link);
        $this->actingAs($content->editor)->get(route('my-tasks.show', $content))->assertOk()->assertSee($second);
    }

    public function test_folder_result_accepted_and_displayed_without_preview(): void
    {
        $content = $this->content();
        $folderUrl = 'https://drive.google.com/drive/folders/1a2b3c4d5e6f7g8h9i0j';
        $this->actingAs($content->editor)->patch(route('my-tasks.update', $content), [
            'production_result_url' => $folderUrl,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($folderUrl, $content->fresh()->production_result_url);
        $this->assertSame(ContentStatus::ForReview, $content->fresh()->status);
        $this->actingAs($content->planner)->get(route('content-planning.review.show', $content))
            ->assertOk()
            ->assertDontSee('<iframe', false)
            ->assertSee('Folder Hasil Desain')
            ->assertSee('Buka Folder di Google Drive')
            ->assertSee($folderUrl);
    }
}
