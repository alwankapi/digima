<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Campus;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_super_admin_can_create_social_media_user_with_campus_access(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $campus = Campus::factory()->create(['code' => 'UBSI']);

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Dina Social',
            'email' => 'dina@example.test',
            'password' => 'kata-sandi-rahasia',
            'password_confirmation' => 'kata-sandi-rahasia',
            'role' => UserRole::AdminSocialMedia->value,
            'is_active' => true,
            'campuses' => [$campus->id],
        ])->assertRedirect(route('users.index'));

        $user = User::where('email', 'dina@example.test')->sole();
        $this->assertSame(UserRole::AdminSocialMedia, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('kata-sandi-rahasia', $user->password));
        $this->assertTrue($user->campuses->contains($campus));
        $this->assertDatabaseHas('activity_logs', ['actor_id' => $admin->id, 'action' => 'created', 'subject_type' => 'user', 'subject_id' => $user->id]);
    }

    public function test_social_media_role_requires_campus_and_other_roles_cannot_manage_users(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $this->actingAs($admin)->post(route('users.store'), ['name' => 'Tanpa Kampus', 'email' => 'tanpa@example.test', 'password' => 'kata-sandi-rahasia', 'password_confirmation' => 'kata-sandi-rahasia', 'role' => UserRole::AdminSocialMedia->value, 'is_active' => true])->assertSessionHasErrors('campuses');
        $this->actingAs($editor)->get(route('users.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('users.create'))->assertForbidden();
    }

    public function test_user_list_filters_and_edit_keeps_affiliation_only_for_eligible_roles(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $planner = User::factory()->create(['name' => 'Nadia Planner', 'role' => UserRole::ContentPlanner, 'affiliation' => 'Rankpillar']);
        $editor = User::factory()->create(['name' => 'Arif Editor', 'role' => UserRole::Editor, 'affiliation' => 'Rankpillar']);

        $this->actingAs($admin)->get(route('users.index', ['search' => 'Nadia', 'role' => UserRole::ContentPlanner->value, 'affiliation' => 'Rankpillar']))->assertOk()->assertSee($planner->name)->assertDontSee($editor->name);
        $this->patch(route('users.update', $planner), ['name' => $planner->name, 'email' => $planner->email, 'role' => UserRole::TaskForce->value, 'is_active' => true])->assertRedirect(route('users.show', $planner));
        $this->assertNull($planner->fresh()->affiliation);
        $this->assertSame(UserRole::TaskForce, $planner->fresh()->role);
        $this->assertSame(1, ActivityLog::count());
    }
}
