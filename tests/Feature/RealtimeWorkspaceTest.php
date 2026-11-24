<?php

namespace Tests\Feature;

use App\Events\WorkspaceUpdated;
use App\Models\Content;
use App\Models\User;
use App\Notifications\EditorAssigned;
use App\UserStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RealtimeWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_access_own_private_channel(): void
    {
        $user = User::factory()->create(['status' => UserStatus::Idle]);
        $this->actingAs($user);

        $response = $this->post('/broadcasting/auth', [
            'channel_name' => "private-user.{$user->id}", 'socket_id' => '123.456',
        ]);

        $response->assertOk();
    }

    public function test_working_user_can_access_own_channel(): void
    {
        $user = User::factory()->create(['status' => UserStatus::Working]);
        $this->actingAs($user);

        $response = $this->post('/broadcasting/auth', [
            'channel_name' => "private-user.{$user->id}", 'socket_id' => '123.456',
        ]);

        $response->assertOk();
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'test-key', 'broadcasting.connections.reverb.secret' => 'test-secret', 'broadcasting.connections.reverb.app_id' => 'test-app']);
        require base_path('routes/channels.php');
    }

    public function test_user_cannot_access_another_users_channel(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->post('/broadcasting/auth', [
            'channel_name' => "private-user.{$other->id}", 'socket_id' => '123.456',
        ])->assertForbidden();
    }

    public function test_inactive_and_archived_users_cannot_access_own_channel(): void
    {
        foreach ([['is_active' => false], ['archived_at' => now()]] as $attributes) {
            $user = User::factory()->create($attributes);
            $this->actingAs($user)->post('/broadcasting/auth', [
                'channel_name' => "private-user.{$user->id}", 'socket_id' => '123.456',
            ])->assertForbidden();
        }
    }

    public function test_guest_cannot_access_private_channel(): void
    {
        $this->post('/broadcasting/auth', ['channel_name' => 'private-user.1', 'socket_id' => '123.456'])->assertForbidden();
    }

    public function test_rolled_back_update_does_not_broadcast(): void
    {
        Event::fake([WorkspaceUpdated::class]);
        $content = Content::factory()->create();
        Event::fake([WorkspaceUpdated::class]);
        DB::beginTransaction();
        $content->update(['title' => 'Rolled back']);
        DB::rollBack();

        Event::assertNotDispatched(WorkspaceUpdated::class);
        $this->assertNotSame('Rolled back', $content->fresh()->title);
    }

    public function test_database_notification_sends_refresh_to_recipient(): void
    {
        Event::fake([WorkspaceUpdated::class]);
        $content = Content::factory()->create(['editor_id' => User::factory()]);
        Event::fake([WorkspaceUpdated::class]);
        $content->editor->notify(new EditorAssigned($content, $content->planner->name));

        Event::assertDispatched(WorkspaceUpdated::class, fn (WorkspaceUpdated $event): bool => $event->type === 'notification.created' && $event->userIds === [$content->editor_id]);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_reassignment_notifies_planner_new_editor_and_previous_editor(): void
    {
        Event::fake([WorkspaceUpdated::class]);
        $content = Content::factory()->create(['editor_id' => User::factory()]);
        $oldEditorId = $content->editor_id;
        $newEditor = User::factory()->create();
        Event::fake([WorkspaceUpdated::class]);

        $content->update(['editor_id' => $newEditor->id]);

        Event::assertDispatched(WorkspaceUpdated::class, function ($event) use ($content, $oldEditorId, $newEditor): bool {
            $this->assertEqualsCanonicalizing([$content->planner_id, $oldEditorId, $newEditor->id], $event->userIds);

            return $event->type === 'content.updated' && $event->contentId === $content->id;
        });
    }
}
