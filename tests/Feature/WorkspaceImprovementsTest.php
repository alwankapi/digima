<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceImprovementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_archive_preserves_content_and_blocks_access(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id]);
        $this->actingAs($admin)->delete(route('users.destroy', $planner))->assertRedirect(route('users.index'));
        $this->assertNotNull($planner->fresh()->archived_at);
        $this->assertFalse($planner->fresh()->is_active);
        $this->assertSame($planner->id, $content->fresh()->planner->id);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $planner->id, 'subject_type' => 'user', 'action' => 'archived']);
        $this->get(route('users.index'))->assertDontSee($planner->email);
        $this->actingAs($planner->fresh())->get(route('content-planner.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('login'), ['email' => $planner->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_archive_rejects_other_roles_and_self(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $this->actingAs($editor)->delete(route('users.destroy', $admin))->assertForbidden();
        $this->actingAs($admin)->delete(route('users.destroy', $admin))->assertStatus(422);
        $this->assertNull($admin->fresh()->archived_at);
    }

    public function test_logout_records_identity_before_session_ends(): void
    {
        $user = User::factory()->create(['role' => UserRole::Editor]);
        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('login_activities', ['user_id' => $user->id, 'user_name' => $user->name, 'role' => 'editor', 'event' => 'logout', 'successful' => true]);
    }
}
