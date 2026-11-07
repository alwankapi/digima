<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Content;
use App\Models\Platform;
use App\Models\User;
use App\Notifications\ContentApproved;
use App\Notifications\ContentRevisionRequested;
use App\Notifications\ContentScheduled;
use App\Notifications\EditorAssigned;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_approval_notifies_only_active_campus_admins_and_editor_and_renders_admin_destination(): void
    {
        $this->withoutVite();
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create();
        $content = Content::factory()->create([
            'planner_id' => $planner->id, 'editor_id' => $editor->id,
            'status' => ContentStatus::ForReview,
        ]);
        $admin = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $admin->campuses()->attach($content->campus_id);
        $excluded = [
            User::factory()->create(['role' => UserRole::AdminSocialMedia]),
            User::factory()->create(['role' => UserRole::AdminSocialMedia, 'is_active' => false]),
            User::factory()->create(['role' => UserRole::AdminSocialMedia, 'archived_at' => now()]),
            User::factory()->create(),
        ];
        foreach (array_slice($excluded, 1) as $user) {
            $user->campuses()->attach($content->campus_id);
        }

        $this->actingAs($planner)->post(route('content-planning.review.decision', $content), ['decision' => 'approve'])
            ->assertRedirect(route('content-planning.review'))->assertSessionHasNoErrors();

        $this->assertSame(ContentStatus::Done, $content->fresh()->status);
        $notification = $admin->notifications()->sole();
        $this->assertSame(ContentApproved::class, $notification->type);
        $this->assertSame(route('admin-social-media.show', $content), $notification->data['url']);
        $this->assertSame(1, $editor->notifications()->count());
        foreach ([...$excluded, $planner] as $user) {
            $this->assertSame(0, $user->notifications()->count());
        }
        $this->actingAs($admin)->get(route('admin-social-media.dashboard'))->assertOk()
            ->assertSee('Belum dibaca (1)')->assertSee($notification->data['description']);
        $this->get($notification->data['url'])->assertOk();
    }

    public function test_scheduling_notifies_other_active_campus_admins_but_not_actor(): void
    {
        $actor = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $content = Content::factory()->create([
            'status' => ContentStatus::Done, 'publication_date' => now()->addDay(),
        ]);
        $actor->campuses()->attach($content->campus_id);
        $admin = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $admin->campuses()->attach($content->campus_id);
        $excluded = [
            User::factory()->create(['role' => UserRole::AdminSocialMedia]),
            User::factory()->create(['role' => UserRole::AdminSocialMedia, 'is_active' => false]),
            User::factory()->create(['role' => UserRole::AdminSocialMedia, 'archived_at' => now()]),
            User::factory()->create(),
        ];
        foreach (array_slice($excluded, 1) as $user) {
            $user->campuses()->attach($content->campus_id);
        }
        $platform = Platform::factory()->create();

        $this->actingAs($actor)->post(route('link-upload.store', $content), [
            'platform_id' => $platform->id, 'link' => 'https://example.com/published',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(ContentStatus::Uploaded, $content->fresh()->status);
        $this->assertSame(ContentScheduled::class, $admin->notifications()->sole()->type);
        $this->assertSame(2, $content->planner->notifications()->count());
        foreach ([...$excluded, $actor] as $user) {
            $this->assertSame(0, $user->notifications()->count());
        }
    }

    public function test_revision_does_not_notify_campus_admins(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create();
        $content = Content::factory()->create([
            'planner_id' => $planner->id, 'editor_id' => $editor->id,
            'status' => ContentStatus::ForReview,
        ]);
        $admin = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $admin->campuses()->attach($content->campus_id);

        $this->actingAs($planner)->post(route('content-planning.review.decision', $content), [
            'decision' => 'revise', 'revision_notes' => 'Perbaiki judul',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(ContentStatus::Revision, $content->fresh()->status);
        $this->assertSame(0, $admin->notifications()->count());
        $this->assertSame(ContentRevisionRequested::class, $editor->notifications()->sole()->type);
    }

    public function test_single_actions_persist_and_cannot_access_other_users_notifications(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $notification = $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => ['title' => 'Konten baru']]);
        $foreign = $other->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => []]);

        $this->actingAs($user)->patchJson(route('notifications.mark-read', $notification->id))->assertOk();
        $this->assertNotNull($notification->fresh()->read_at);
        $readAt = $notification->fresh()->read_at->toDateTimeString();
        $this->patchJson(route('notifications.mark-read', $notification->id))->assertOk();
        $this->assertSame($readAt, $notification->fresh()->read_at->toDateTimeString());
        $this->patchJson(route('notifications.mark-read', $foreign->id))->assertNotFound();
        $this->deleteJson(route('notifications.destroy', $foreign->id))->assertNotFound();
        $this->assertNull($foreign->fresh()->read_at);
        $this->deleteJson(route('notifications.destroy', $notification->id))->assertOk();
        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
        $this->assertDatabaseHas('notifications', ['id' => $foreign->id]);
    }

    public function test_notification_actions_require_authentication(): void
    {
        $id = (string) Str::uuid();
        $this->patchJson(route('notifications.mark-read', $id))->assertUnauthorized();
        $this->deleteJson(route('notifications.destroy', $id))->assertUnauthorized();
        $this->postJson(route('notifications.read'))->assertUnauthorized();
        $this->deleteJson(route('notifications.clear'))->assertUnauthorized();
    }

    public function test_bulk_json_actions_preserve_unread_and_other_users_notifications(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $read = $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => [], 'read_at' => now()]);
        $unread = $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => []]);
        $foreign = $other->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => [], 'read_at' => now()]);

        $this->actingAs($user)->deleteJson(route('notifications.clear'))->assertOk();
        $this->assertDatabaseMissing('notifications', ['id' => $read->id]);
        $this->assertNull($unread->fresh()->read_at);
        $this->assertDatabaseHas('notifications', ['id' => $foreign->id]);
        $this->postJson(route('notifications.read'))->assertOk();
        $this->assertNotNull($unread->fresh()->read_at);
    }

    public function test_dropdown_renders_all_counts_groups_legacy_data_and_safe_links(): void
    {
        $this->travelTo(now()->setTime(14, 30));
        $user = User::factory()->create();
        foreach (range(1, 32) as $index) {
            $user->notifications()->create([
                'id' => (string) Str::uuid(), 'type' => 'test',
                'data' => ['title' => 'Notifikasi '.$index, 'type' => 'deadline', 'description' => 'Deadline besok', 'url' => '/konten'],
                'created_at' => now()->subDays($index % 3),
                'read_at' => $index <= 12 ? null : now(),
            ]);
        }
        $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'legacy', 'data' => ['title' => '<script>alert(1)</script>', 'url' => 'javascript:alert(1)']]);
        $html = $this->blade('<x-notification-dropdown :user="$user" />', ['user' => $user]);
        $html->assertSee('Semua (33)')->assertSee('Belum dibaca (13)')->assertSee('Dibaca (20)')
            ->assertSee('9+')->assertSee('Hari ini')->assertSee('Kemarin')->assertSee('Lebih lama')
            ->assertSee('Deadline besok')->assertSee('data-tone="red"', false)
            ->assertSee('&lt;script&gt;', false)->assertDontSee('javascript:alert(1)', false);
    }

    public function test_empty_dropdown_hides_badge_and_displays_empty_message(): void
    {
        $user = User::factory()->create();
        $this->blade('<x-notification-dropdown :user="$user" />', ['user' => $user])
            ->assertSee('Semua (0)')->assertSee('Belum dibaca (0)')->assertSee('Dibaca (0)')
            ->assertSee('Belum ada notifikasi')->assertSee('data-notification-badge  hidden', false);
    }

    public function test_dropdown_maps_notification_types_and_legacy_content_destination(): void
    {
        $user = User::factory()->create();
        $content = Content::factory()->create();
        foreach (['editor_assigned', 'content_revision_requested', 'content_approved', 'unknown'] as $type) {
            $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => ['type' => $type, 'content_id' => $content->id]]);
        }
        $this->blade('<x-notification-dropdown :user="$user" />', ['user' => $user])
            ->assertSee('data-tone="blue"', false)->assertSee('data-tone="amber"', false)
            ->assertSee('data-tone="green"', false)->assertSee('data-tone="gray"', false)
            ->assertSee(route('my-tasks.show', $content));
    }

    public function test_new_assignment_and_status_notifications_include_description_and_destination(): void
    {
        $user = User::factory()->create(['name' => 'Afif Shaquille']);
        $content = Content::factory()->create();
        $user->notify(new EditorAssigned($content, 'Planner'));
        $user->notify(new ContentApproved($content, 'Planner'));
        $user->notify(new ContentRevisionRequested($content, 'Planner', 'Perbaiki judul'));

        $data = $user->notifications()->get()->pluck('data')->keyBy('type');
        $this->assertSame('Ditugaskan ke Afif Shaquille oleh Planner', $data['editor_assigned']['description']);
        $this->assertSame(route('my-tasks.show', $content), $data['editor_assigned']['url']);
        $this->assertSame('Status diubah ke Approved oleh Planner', $data['content_approved']['description']);
        $this->assertSame('Revisi diminta oleh Planner: Perbaiki judul', $data['content_revision_requested']['description']);
    }

    public function test_read_and_clear_actions_only_affect_the_current_user(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        foreach ([$a, $b] as $user) {
            $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => ['title' => 'Assignment', 'message' => 'Untuk pengguna ini'], 'read_at' => null]);
        }
        $this->actingAs($a)->post('/notifications/read')->assertRedirect();
        $this->assertSame(0, $a->unreadNotifications()->count());
        $this->assertSame(1, $b->unreadNotifications()->count());
        $this->delete('/notifications/read')->assertRedirect();
        $this->assertSame(0, $a->notifications()->count());
        $this->assertSame(1, $b->notifications()->count());
    }
}
