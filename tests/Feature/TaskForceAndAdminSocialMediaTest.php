<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Campus;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\LinkUpload;
use App\Models\Platform;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskForceAndAdminSocialMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_task_force_can_submit_finished_content(): void
    {
        $taskForce = User::factory()->create(['role' => UserRole::TaskForce]);
        $campus = Campus::factory()->create();
        $pillar = ContentPillar::factory()->create();
        $type = ContentType::factory()->create();
        $platform = Platform::factory()->create();

        $this->actingAs($taskForce)->post(route('task-force.store'), [
            'title' => 'Konten Jadi TF',
            'campus_id' => $campus->id,
            'content_pillar_id' => $pillar->id,
            'content_type_id' => $type->id,
            'asset_link' => 'https://drive.google.com/test',
            'publication_date' => now()->addDays(7)->toDateString(),
            'platforms' => [$platform->id],
            'brief' => 'Brief konten jadi',
        ])->assertRedirect(route('task-force.index'));

        $content = Content::where('title', 'Konten Jadi TF')->sole();
        $this->assertSame($taskForce->id, $content->task_force_id);
        $this->assertSame($taskForce->id, $content->planner_id);
        $this->assertSame('Task Force', $content->section);
        $this->assertSame(ContentStatus::Done, $content->status);
        $this->assertStringStartsWith('TF-', $content->content_code);
    }

    public function test_task_force_only_sees_own_content(): void
    {
        $taskForce1 = User::factory()->create(['role' => UserRole::TaskForce]);
        $taskForce2 = User::factory()->create(['role' => UserRole::TaskForce]);
        $content1 = Content::factory()->create(['task_force_id' => $taskForce1->id, 'section' => 'Task Force', 'publication_date' => now()]);
        $content2 = Content::factory()->create(['task_force_id' => $taskForce2->id, 'section' => 'Task Force', 'publication_date' => now()]);

        $this->actingAs($taskForce1)
            ->get(route('task-force.index'))
            ->assertOk()
            ->assertSee($content1->title)
            ->assertDontSee($content2->title);

        $this->get(route('task-force.show', $content2))->assertForbidden();
    }

    public function test_task_force_section_cannot_be_forged(): void
    {
        $taskForce = User::factory()->create(['role' => UserRole::TaskForce]);
        $campus = Campus::factory()->create();
        $pillar = ContentPillar::factory()->create();
        $type = ContentType::factory()->create();
        $platform = Platform::factory()->create();

        $this->actingAs($taskForce)->post(route('task-force.store'), [
            'title' => 'Test Forge',
            'campus_id' => $campus->id,
            'section' => 'DIGIMA',
            'content_pillar_id' => $pillar->id,
            'content_type_id' => $type->id,
            'asset_link' => 'https://drive.google.com/test',
            'publication_date' => now()->addDays(7)->toDateString(),
            'platforms' => [$platform->id],
        ])->assertRedirect();

        $content = Content::where('title', 'Test Forge')->sole();
        $this->assertSame('Task Force', $content->section);
    }

    public function test_admin_social_media_only_sees_assigned_campus(): void
    {
        $adminSM = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus1 = Campus::factory()->create();
        $campus2 = Campus::factory()->create();
        $adminSM->campuses()->attach($campus1->id);

        $content1 = Content::factory()->create(['campus_id' => $campus1->id, 'status' => ContentStatus::Done, 'publication_date' => now()]);
        $content2 = Content::factory()->create(['campus_id' => $campus2->id, 'status' => ContentStatus::Done, 'publication_date' => now()]);

        $this->actingAs($adminSM)
            ->get(route('admin-social-media.index'))
            ->assertOk()
            ->assertSee($content1->title)
            ->assertDontSee($content2->title);

        $this->get(route('admin-social-media.show', $content2))->assertForbidden();
    }

    public function test_admin_social_media_cannot_access_other_campus_via_url(): void
    {
        $adminSM = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus1 = Campus::factory()->create();
        $campus2 = Campus::factory()->create();
        $adminSM->campuses()->attach($campus1->id);

        $content = Content::factory()->create(['campus_id' => $campus2->id, 'status' => ContentStatus::Done, 'publication_date' => now()]);
        $platform = Platform::factory()->create();
        $content->platforms()->attach($platform->id);

        $this->actingAs($adminSM)->get(route('admin-social-media.show', $content))->assertForbidden();

        $this->post(route('link-upload.store', $content), [
            'platform_id' => $platform->id,
            'link' => 'https://instagram.com/p/test',
        ])->assertForbidden();
    }

    public function test_link_upload_unique_per_content_platform(): void
    {
        $adminSM = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create();
        $adminSM->campuses()->attach($campus->id);
        $platform = Platform::factory()->create();
        $content = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Done, 'publication_date' => now()]);
        $content->platforms()->attach($platform->id);

        $this->actingAs($adminSM)->post(route('link-upload.store', $content), [
            'platform_id' => $platform->id,
            'link' => 'https://instagram.com/p/test1',
        ])->assertRedirect();

        $this->assertDatabaseHas('link_uploads', [
            'content_id' => $content->id,
            'platform_id' => $platform->id,
            'link' => 'https://instagram.com/p/test1',
        ]);

        $this->post(route('link-upload.store', $content), [
            'platform_id' => $platform->id,
            'link' => 'https://instagram.com/p/test2',
        ])->assertRedirect();

        $this->assertSame(1, LinkUpload::where('content_id', $content->id)->where('platform_id', $platform->id)->count());
    }

    public function test_status_transition_done_to_uploaded(): void
    {
        $adminSM = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create();
        $adminSM->campuses()->attach($campus->id);
        $platform = Platform::factory()->create();
        $content = Content::factory()->create([
            'campus_id' => $campus->id,
            'status' => ContentStatus::Done,
            'publication_date' => now()->addWeek(),
        ]);
        $content->platforms()->attach($platform->id);

        $this->assertSame(ContentStatus::Done, $content->status);

        $this->actingAs($adminSM)->post(route('link-upload.store', $content), [
            'platform_id' => $platform->id,
            'link' => 'https://instagram.com/p/test',
        ])->assertRedirect();

        $content->refresh();
        $this->assertSame(ContentStatus::Uploaded, $content->status);
    }

    public function test_delete_last_link_reverts_status_to_scheduled(): void
    {
        $adminSM = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create();
        $adminSM->campuses()->attach($campus->id);
        $platform = Platform::factory()->create();
        $content = Content::factory()->create([
            'campus_id' => $campus->id,
            'status' => ContentStatus::Uploaded,
            'publication_date' => now()->addWeek(),
        ]);
        $content->platforms()->attach($platform->id);
        $linkUpload = LinkUpload::create([
            'content_id' => $content->id,
            'platform_id' => $platform->id,
            'link' => 'https://instagram.com/p/test',
            'uploaded_by' => $adminSM->id,
        ]);

        $this->actingAs($adminSM)
            ->delete(route('link-upload.destroy', [$content, $linkUpload]))
            ->assertRedirect();

        $content->refresh();
        $this->assertSame(ContentStatus::Scheduled, $content->status);
        $this->assertSame(0, $content->linkUploads()->count());
    }

    public function test_activity_log_created_for_link_upload(): void
    {
        $adminSM = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create();
        $adminSM->campuses()->attach($campus->id);
        $platform = Platform::factory()->create(['name' => 'Instagram']);
        $content = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Done, 'publication_date' => now()]);
        $content->platforms()->attach($platform->id);

        $this->actingAs($adminSM)->post(route('link-upload.store', $content), [
            'platform_id' => $platform->id,
            'link' => 'https://instagram.com/p/test',
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => Content::class,
            'subject_id' => $content->id,
            'actor_id' => $adminSM->id,
            'action' => 'uploaded',
        ]);
    }

    public function test_notifications_sent_on_status_transitions(): void
    {
        $adminSM = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $campus = Campus::factory()->create();
        $adminSM->campuses()->attach($campus->id);
        $platform = Platform::factory()->create();
        $content = Content::factory()->create([
            'campus_id' => $campus->id,
            'planner_id' => $planner->id,
            'status' => ContentStatus::Done,
            'publication_date' => now()->addWeek(),
        ]);
        $content->platforms()->attach($platform->id);

        $this->actingAs($adminSM)->post(route('link-upload.store', $content), [
            'platform_id' => $platform->id,
            'link' => 'https://instagram.com/p/test',
        ])->assertRedirect();

        // Planner receives 2 notifications: ContentScheduled and ContentUploaded
        $this->assertSame(2, $planner->notifications()->count());
    }

    public function test_unauthorized_roles_cannot_access_task_force_endpoints(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create(['section' => 'Task Force', 'publication_date' => now()]);

        $this->actingAs($editor)->get(route('task-force.index'))->assertForbidden();
        $this->get(route('task-force.create'))->assertForbidden();
        $this->post(route('task-force.store'), [])->assertForbidden();
        $this->get(route('task-force.show', $content))->assertForbidden();
    }

    public function test_unauthorized_roles_cannot_access_admin_social_media_endpoints(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create(['status' => ContentStatus::Done, 'publication_date' => now()]);

        $this->actingAs($editor)->get(route('admin-social-media.index'))->assertForbidden();
        $this->get(route('admin-social-media.show', $content))->assertForbidden();
    }
}
