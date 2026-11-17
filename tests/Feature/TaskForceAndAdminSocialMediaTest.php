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
use App\Notifications\ContentUploaded;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TaskForceAndAdminSocialMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public static function publicationMaterialLinks(): array
    {
        return [
            'internal finished output' => ['DIGIMA', 'https://drive.google.com/file/d/final/view', 'https://drive.google.com/file/d/final/view'],
            'internal raw asset stays hidden' => ['DIGIMA', null, null],
            'external finished asset' => ['Marcom', null, 'https://drive.google.com/file/d/raw/view'],
            'unsafe finished URL' => ['DIGIMA', 'javascript:alert(1)', null],
        ];
    }

    #[DataProvider('publicationMaterialLinks')]
    public function test_publication_detail_shows_finished_material_without_exposing_internal_raw_assets(string $section, ?string $resultUrl, ?string $expectedUrl): void
    {
        $admin = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create();
        $admin->campuses()->attach($campus);
        $content = Content::factory()->create([
            'campus_id' => $campus->id,
            'section' => $section,
            'status' => ContentStatus::Done,
            'production_result_url' => $resultUrl,
            'asset_link' => 'https://drive.google.com/file/d/raw/view',
        ]);

        $response = $this->actingAs($admin)->get(route('admin-social-media.show', $content));

        $response->assertOk()->assertSee('Informasi Publikasi')->assertSee('Link Hasil Edit · konten jadi');
        if ($expectedUrl) {
            $response->assertSee('href="'.$expectedUrl.'"', false);
        } else {
            $response->assertSee('Link Hasil Edit belum tersedia');
        }
        if ($section === 'DIGIMA') {
            $response->assertDontSee('https://drive.google.com/file/d/raw/view');
        }
        $response->assertDontSee('href="javascript:', false);
    }

    public static function publicationPlatformSelections(): array
    {
        return [
            'DIGIMA without platforms' => ['DIGIMA', false],
            'Marcom without platforms' => ['Marcom', false],
            'Task Force without platforms' => ['Task Force', false],
            'selected platforms only' => ['DIGIMA', true],
        ];
    }

    #[DataProvider('publicationPlatformSelections')]
    public function test_publication_detail_shows_upload_inputs_for_available_platforms(string $section, bool $hasSelectedPlatform): void
    {
        $admin = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create();
        $admin->campuses()->attach($campus);
        $platform = Platform::factory()->create();
        $otherPlatform = Platform::factory()->create();
        $content = Content::factory()->create([
            'campus_id' => $campus->id,
            'section' => $section,
            'status' => ContentStatus::Done,
        ]);
        if ($hasSelectedPlatform) {
            $content->platforms()->attach($platform);
        }

        $response = $this->actingAs($admin)->get(route('admin-social-media.show', $content));

        $response->assertOk()
            ->assertSee('action="'.route('link-upload.store', $content).'"', false)
            ->assertSee('name="platform_id" value="'.$platform->id.'"', false)
            ->assertSee('name="link" type="url"', false)
            ->assertSee('Simpan Link Upload');
        if ($hasSelectedPlatform) {
            $response->assertDontSee('name="platform_id" value="'.$otherPlatform->id.'"', false);
        } else {
            $response->assertSee('name="platform_id" value="'.$otherPlatform->id.'"', false);
        }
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
            'publication_date' => now()->addDays(7)->format('Y-m-d\TH:i'),
            'platforms' => [$platform->id],
            'task_force_notes' => 'Catatan konten jadi',
        ])->assertRedirect(route('task-force.index'));

        $content = Content::where('title', 'Konten Jadi TF')->sole();
        $this->assertSame($taskForce->id, $content->task_force_id);
        $this->assertSame($taskForce->id, $content->planner_id);
        $this->assertSame('Task Force', $content->section);
        $this->assertSame(ContentStatus::Done, $content->status);
        $this->assertStringStartsWith('TF-', $content->content_code);
        $this->assertSame('Catatan konten jadi', $content->task_force_notes);
        $this->assertNull($content->brief);
        $this->assertSame($pillar->id, $content->content_pillar_id);
        $this->assertSame($type->id, $content->content_type_id);
        $this->assertSame($platform->id, $content->platforms()->sole()->id);
    }

    public static function optionalTaskForceMetadata(): array
    {
        return [
            'omitted' => [[]],
            'empty fields' => [['content_pillar_id' => '', 'content_type_id' => '', 'platforms' => []]],
            'null fields' => [['content_pillar_id' => null, 'content_type_id' => null, 'platforms' => null]],
        ];
    }

    #[DataProvider('optionalTaskForceMetadata')]
    public function test_task_force_without_metadata_can_be_viewed_and_published(array $metadata): void
    {
        $taskForce = User::factory()->create(['role' => UserRole::TaskForce]);
        $campus = Campus::factory()->create();
        $platform = Platform::factory()->create();

        $this->actingAs($taskForce)->get(route('task-force.create'))
            ->assertOk()->assertSee('name="task_force_notes"', false)
            ->assertDontSee('name="brief"', false)
            ->assertDontSee('name="content_pillar_id" required', false)
            ->assertDontSee('name="content_type_id" required', false);

        $this->post(route('task-force.store'), array_merge([
            'title' => 'Konten tanpa klasifikasi',
            'campus_id' => $campus->id,
            'asset_link' => 'https://drive.google.com/file/d/final/view',
            'publication_date' => now()->format('Y-m-d\TH:i'),
            'task_force_notes' => 'Tolong publikasikan sore hari.',
            'brief' => 'Brief tidak boleh disimpan.',
        ], $metadata))->assertRedirect(route('task-force.index'))->assertSessionHasNoErrors();

        $content = Content::where('title', 'Konten tanpa klasifikasi')->sole();
        $this->assertNull($content->content_pillar_id);
        $this->assertNull($content->content_type_id);
        $this->assertNull($content->brief);
        $this->assertSame(0, $content->platforms()->count());
        $this->assertSame(ContentStatus::Done, $content->status);
        $this->get(route('task-force.index'))->assertOk()->assertSee($content->title);
        $this->get(route('task-force.show', $content))->assertOk()->assertSee($content->task_force_notes);
        $this->get(route('publish-calendar.index'))->assertOk()->assertSee($content->title);

        $admin = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $admin->campuses()->attach($campus);
        $this->actingAs($admin)->get(route('admin-social-media.index'))->assertOk()->assertSee($content->title);
        $this->get(route('admin-social-media.show', $content))->assertOk()
            ->assertSee($content->task_force_notes)->assertSee($platform->name);
        $this->post(route('link-upload.store', $content), [
            'platform_id' => $platform->id,
            'link' => 'https://instagram.com/p/finished',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(ContentStatus::Uploaded, $content->fresh()->status);
        $this->get(route('admin-social-media.show', $content))->assertOk()->assertSee('https://instagram.com/p/finished');
    }

    public function test_task_force_optional_values_are_still_validated(): void
    {
        $taskForce = User::factory()->create(['role' => UserRole::TaskForce]);
        $campus = Campus::factory()->create();
        $this->actingAs($taskForce)->post(route('task-force.store'), [
            'title' => 'Konten tidak valid',
            'campus_id' => $campus->id,
            'asset_link' => 'https://drive.google.com/file/d/final/view',
            'publication_date' => now()->format('Y-m-d\TH:i'),
            'content_pillar_id' => -1,
            'content_type_id' => -1,
            'platforms' => [-1],
            'task_force_notes' => str_repeat('x', 5001),
        ])->assertSessionHasErrors(['content_pillar_id', 'content_type_id', 'platforms.0', 'task_force_notes']);
        $this->assertDatabaseCount('contents', 0);
    }

    public function test_task_force_can_omit_notes_and_legacy_brief_remains_visible_as_notes(): void
    {
        $taskForce = User::factory()->create(['role' => UserRole::TaskForce]);
        $campus = Campus::factory()->create();
        $this->actingAs($taskForce)->post(route('task-force.store'), [
            'title' => 'Tanpa catatan',
            'campus_id' => $campus->id,
            'asset_link' => 'https://drive.google.com/file/d/final/view',
            'publication_date' => now()->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $content = Content::where('title', 'Tanpa catatan')->sole();
        $this->assertNull($content->task_force_notes);
        $content->update(['brief' => 'Deskripsi lama tetap tersedia.']);
        $this->get(route('task-force.show', $content))->assertOk()
            ->assertSee('Catatan')->assertSee('Deskripsi lama tetap tersedia.')->assertDontSee('Brief/Deskripsi');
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
            'publication_date' => now()->addDays(7)->format('Y-m-d\TH:i'),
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

    public function test_multiple_links_per_platform_can_be_added_viewed_edited_and_deleted(): void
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

        $links = $content->linkUploads()->orderBy('id')->get();
        $this->assertCount(2, $links);
        $this->assertSame('https://instagram.com/p/test1', $links->first()->link);
        $this->assertSame('https://instagram.com/p/test2', $links->last()->link);
        $this->assertSame(ContentStatus::Uploaded, $content->fresh()->status);

        $notification = new ContentUploaded($content);
        $this->assertSame(1, $notification->toArray($adminSM)['platform_count']);

        $this->post(route('link-upload.store', $content), [
            'platform_id' => $platform->id,
            'link' => 'not-a-url',
        ])->assertSessionHasErrors('link');
        $this->assertSame(2, $content->linkUploads()->count());

        $this->get(route('admin-social-media.show', $content))
            ->assertOk()
            ->assertSee('https://instagram.com/p/test1')
            ->assertSee('https://instagram.com/p/test2')
            ->assertSee('Tambah Link Publikasi');

        $this->patch(route('link-upload.update', [$content, $links->first()]), [
            'link' => 'https://instagram.com/p/edited',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('https://instagram.com/p/edited', $links->first()->fresh()->link);
        $this->assertSame('https://instagram.com/p/test2', $links->last()->fresh()->link);

        $this->delete(route('link-upload.destroy', [$content, $links->first()]))
            ->assertRedirect();
        $this->assertSame($links->last()->id, $content->linkUploads()->sole()->id);
        $this->assertSame(ContentStatus::Uploaded, $content->fresh()->status);

        $this->delete(route('link-upload.destroy', [$content, $links->last()]))
            ->assertRedirect();
        $this->assertSame(0, $content->linkUploads()->count());
        $this->assertSame(ContentStatus::Scheduled, $content->fresh()->status);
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
