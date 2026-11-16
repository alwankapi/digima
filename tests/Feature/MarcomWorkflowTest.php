<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Campus;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Platform;
use App\Models\User;
use App\Notifications\EditorAssigned;
use App\UserRole;
use App\UserStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MarcomWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function createContentData($overrides = [])
    {
        $campus = Campus::factory()->create();
        $pillar = ContentPillar::factory()->create();
        $type = ContentType::factory()->create();
        $platform = Platform::factory()->create();

        return array_merge([
            'title' => 'Test Marcom',
            'asset_link' => 'https://example.org/marcom',
            'publication_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'brief' => 'Brief Marcom siap publikasi.',
            'campus_id' => $campus->id,
            'section' => 'Marcom',
            'content_pillar_id' => $pillar->id,
            'content_type_id' => $type->id,
            'platforms' => [$platform->id],
            'draft_date' => now()->format('Y-m-d'),
            'production_deadline' => now()->addWeek()->format('Y-m-d\TH:i'),
        ], $overrides);
    }

    public function test_planner_can_create_multiple_tasks_for_an_editor_with_existing_work(): void
    {
        Notification::fake();
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'status' => UserStatus::Working]);
        $existing = Content::factory()->create([
            'planner_id' => $planner->id,
            'editor_id' => $editor->id,
            'section' => 'DIGIMA',
            'status' => ContentStatus::OnProgress,
        ]);
        $data = $this->createContentData(['section' => 'DIGIMA', 'editor_id' => $editor->id]);

        $this->actingAs($planner)->get(route('content-planning.create'))
            ->assertOk()->assertSee($editor->name)->assertDontSee('Working')->assertDontSee('Idle');

        foreach (['Tugas tambahan pertama', 'Tugas tambahan kedua'] as $title) {
            $this->post(route('content-planning.store'), array_replace($data, ['title' => $title]))
                ->assertSessionHasNoErrors()->assertRedirect(route('content-planning.index'));
            $this->assertDatabaseHas('contents', [
                'title' => $title,
                'editor_id' => $editor->id,
                'planner_id' => $planner->id,
                'status' => ContentStatus::OnProgress->value,
            ]);
        }

        $this->assertSame($editor->id, $existing->fresh()->editor_id);
        $this->assertSame(3, Content::where('editor_id', $editor->id)->count());
        Notification::assertSentToTimes($editor, EditorAssigned::class, 2);
    }

    public function test_creation_rejects_inactive_editors_and_non_editor_accounts(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $inactive = User::factory()->create(['role' => UserRole::Editor, 'is_active' => false]);
        $data = $this->createContentData(['section' => 'DIGIMA']);

        foreach ([$inactive, $planner] as $invalidEditor) {
            $this->actingAs($planner)->post(route('content-planning.store'), array_replace($data, ['editor_id' => $invalidEditor->id]))
                ->assertUnprocessable();
        }

        $this->assertDatabaseCount('contents', 0);
    }

    public function test_marcom_can_be_created_without_brief(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $data = $this->createContentData();
        unset($data['brief']);
        $this->actingAs($planner)->post(route('content-planning.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('contents', ['title' => 'Test Marcom', 'section' => 'Marcom', 'editor_id' => null, 'brief' => null]);
    }

    public function test_digima_edit_assigns_active_editor_and_rejects_inactive_editor(): void
    {
        Notification::fake();
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'section' => 'DIGIMA', 'status' => ContentStatus::Filmed, 'editor_id' => null]);
        $data = $this->createContentData(['section' => 'DIGIMA', 'editor_id' => $editor->id]);
        $this->actingAs($planner)->patch(route('content-planning.update', $content), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($editor->id, $content->fresh()->editor_id);
        $this->assertSame(ContentStatus::OnProgress, $content->fresh()->status);
        Notification::assertSentTo($editor, EditorAssigned::class);
        $inactive = User::factory()->create(['role' => UserRole::Editor, 'is_active' => false]);
        $data['editor_id'] = $inactive->id;
        $this->patch(route('content-planning.update', $content), $data)->assertStatus(422);
        $this->assertSame($editor->id, $content->fresh()->editor_id);
    }

    public function test_marcom_asset_and_editor_validation_on_create_and_update(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'section' => 'Marcom', 'status' => ContentStatus::Done, 'publication_date' => null]);
        $this->actingAs($planner);
        foreach (['asset_link' => '', 'editor_id' => User::factory()->create()->id, 'status' => 'approved'] as $field => $value) {
            $data = $this->createContentData([$field => $value]);
            $this->postJson(route('content-planning.store'), $data)->assertUnprocessable()->assertJsonValidationErrors($field);
            $this->patchJson(route('content-planning.update', $content), $data)->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->postJson(route('content-planning.store'), $this->createContentData(['asset_link' => 'not-url']))->assertUnprocessable()->assertJsonValidationErrors('asset_link');
    }

    public function test_marcom_edit_schedules_and_logs_but_cannot_remove_date(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'section' => 'Marcom', 'status' => ContentStatus::Done, 'publication_date' => null]);
        $data = $this->createContentData(['publication_date' => '2026-10-20T10:00']);
        $this->actingAs($planner)->get(route('content-planning.edit', $content))->assertOk();
        $this->patch(route('content-planning.update', $content), $data)->assertSessionHasNoErrors();
        $this->assertSame(ContentStatus::Scheduled, $content->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $content->id, 'action' => 'publication_rescheduled']);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $content->id, 'action' => 'scheduled']);
        $this->patchJson(route('content-planning.update', $content), array_merge($data, ['publication_date' => null]))->assertUnprocessable()->assertJsonValidationErrors('publication_date');
        $this->assertSame('2026-10-20', $content->fresh()->publication_date->format('Y-m-d'));
    }

    public function test_regular_content_with_editor_or_review_status_cannot_convert_to_marcom(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        foreach ([['editor_id' => User::factory()->create()->id], ['status' => ContentStatus::ForReview]] as $attributes) {
            $content = Content::factory()->create(array_merge(['planner_id' => $planner->id, 'section' => 'DIGIMA'], $attributes));
            $this->actingAs($planner)->patchJson(route('content-planning.update', $content), $this->createContentData())->assertUnprocessable()->assertJsonValidationErrors('section');
            $this->assertSame('DIGIMA', $content->fresh()->section);
        }
    }

    public function test_marcom_rejects_production_review_and_assignment_even_with_legacy_editor(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'editor_id' => $editor->id, 'section' => 'Marcom', 'status' => ContentStatus::OnProgress]);
        $this->actingAs($editor);
        $this->get(route('my-tasks.index'))->assertDontSee($content->content_code);
        $this->get(route('my-tasks.show', $content))->assertForbidden();
        $this->get(route('my-tasks.edit', $content))->assertForbidden();
        $this->patchJson(route('my-tasks.update', $content), ['asset_link' => 'https://example.org/asset'])->assertForbidden();
        $this->postJson(route('my-tasks.submit-review', $content))->assertForbidden();
        $this->actingAs($planner)->postJson(route('content-planning.assign', $content), ['editor_id' => $editor->id])->assertUnprocessable();
        $content->update(['status' => ContentStatus::ForReview]);
        $this->get(route('content-planning.review'))->assertDontSee($content->content_code);
        $this->get(route('content-planning.review.show', $content))->assertUnprocessable();
        foreach (['approve', 'revise'] as $decision) {
            $this->postJson(route('content-planning.review.decision', $content), ['decision' => $decision, 'revision_notes' => 'Catatan revisi'])->assertUnprocessable();
        }
        $this->assertSame(ContentStatus::ForReview, $content->fresh()->status);
    }

    public function test_marcom_link_upload_obeys_campus_scope_and_existing_status_rules(): void
    {
        $admin = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $other = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $content = Content::factory()->create(['section' => 'Marcom', 'status' => ContentStatus::Scheduled, 'publication_date' => now()]);
        $admin->campuses()->attach($content->campus_id);
        $platform = Platform::factory()->create();
        $data = ['platform_id' => $platform->id, 'link' => 'https://example.org/upload'];
        $this->actingAs($other)->post(route('link-upload.store', $content), $data)->assertForbidden();
        $this->actingAs($admin)->post(route('link-upload.store', $content), $data)->assertRedirect();
        $this->assertSame(ContentStatus::Uploaded, $content->fresh()->status);
        $link = $content->linkUploads()->sole();
        $this->patch(route('link-upload.update', [$content, $link]), ['link' => 'https://example.org/new'])->assertRedirect();
        $this->delete(route('link-upload.destroy', [$content, $link]))->assertRedirect();
        $this->assertSame(ContentStatus::Scheduled, $content->fresh()->status);
    }

    public function test_planner_can_create_marcom_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $data = $this->createContentData();

        $this->actingAs($planner)
            ->post(route('content-planning.store'), $data)
            ->assertRedirect(route('content-planning.index'));

        $content = Content::where('title', 'Test Marcom')->sole();
        $this->assertSame('Marcom', $content->section);
        $this->assertNull($content->editor_id);
    }

    public function test_marcom_with_publication_date_becomes_scheduled(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $data = $this->createContentData(['publication_date' => now()->addWeek()->format('Y-m-d\TH:i')]);

        $this->actingAs($planner)->post(route('content-planning.store'), $data);

        $content = Content::where('title', 'Test Marcom')->sole();
        $this->assertSame(ContentStatus::Scheduled, $content->status);
    }

    public function test_marcom_requires_publication_date(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $data = $this->createContentData(['publication_date' => null]);

        $this->actingAs($planner)->post(route('content-planning.store'), $data)
            ->assertSessionHasErrors('publication_date');
        $this->assertDatabaseCount('contents', 0);
    }

    public function test_marcom_accepts_finished_content_without_platforms_or_production_fields(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $data = $this->createContentData(['production_notes' => 'Catatan publikasi', 'is_priority' => true]);
        unset($data['platforms'], $data['draft_date'], $data['production_deadline']);

        $this->actingAs($planner)->post(route('content-planning.store'), $data)
            ->assertSessionHasNoErrors()->assertRedirect();

        $content = Content::where('title', $data['title'])->sole();
        $this->assertSame(ContentStatus::Scheduled, $content->status);
        $this->assertSame($data['asset_link'], $content->asset_link);
        $this->assertSame('Catatan publikasi', $content->production_notes);
        $this->assertNull($content->editor_id);
        $this->assertNull($content->brief);
        $this->assertFalse($content->is_priority);
        $this->assertCount(0, $content->platforms);
    }

    public function test_marcom_cannot_have_editor(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $data = $this->createContentData(['editor_id' => $editor->id]);

        $this->actingAs($planner)
            ->post(route('content-planning.store'), $data)
            ->assertSessionHasErrors('editor_id');
    }

    public function test_marcom_appears_in_admin_social_media_list(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $adminSM = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create();
        $adminSM->campuses()->attach($campus->id);

        $data = $this->createContentData([
            'campus_id' => $campus->id,
            'publication_date' => now()->format('Y-m-d\TH:i'),
        ]);

        $this->actingAs($planner)->post(route('content-planning.store'), $data);

        $content = Content::where('title', 'Test Marcom')->sole();

        $this->actingAs($adminSM)
            ->get(route('admin-social-media.index'))
            ->assertSee($content->content_code);
    }

    public function test_admin_social_media_cannot_see_marcom_from_other_campus(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $adminSM = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus1 = Campus::factory()->create();
        $campus2 = Campus::factory()->create();
        $adminSM->campuses()->attach($campus1->id);

        $data = $this->createContentData([
            'campus_id' => $campus2->id,
            'publication_date' => now()->format('Y-m-d\TH:i'),
        ]);

        $this->actingAs($planner)->post(route('content-planning.store'), $data);

        $content = Content::where('title', 'Test Marcom')->sole();

        $this->actingAs($adminSM)
            ->get(route('admin-social-media.index'))
            ->assertDontSee($content->content_code);

        $this->actingAs($adminSM)
            ->get(route('admin-social-media.show', $content))
            ->assertForbidden();
    }

    public function test_marcom_appears_in_publish_calendar(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $data = $this->createContentData(['publication_date' => now()->format('Y-m-d\TH:i')]);

        $this->actingAs($planner)->post(route('content-planning.store'), $data);

        $content = Content::where('title', 'Test Marcom')->sole();

        $this->actingAs($planner)
            ->get(route('publish-calendar.index'))
            ->assertSee($content->content_code);
    }

    public function test_editor_cannot_access_marcom_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $data = $this->createContentData(['publication_date' => now()->format('Y-m-d\TH:i')]);
        $this->actingAs($planner)->post(route('content-planning.store'), $data);

        $content = Content::where('title', 'Test Marcom')->sole();

        $this->actingAs($editor)
            ->get(route('my-tasks.index'))
            ->assertDontSee($content->content_code);
    }
}
