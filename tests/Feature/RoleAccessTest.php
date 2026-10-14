<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\User;
use App\UserRole;
use Database\Seeders\CampusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_all_five_menus_and_direct_role_boundaries_are_enforced(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);
            foreach ($role->menu() as $page => $label) {
                $this->actingAs($user)->get(route('workspace', ['role' => $role->value, 'page' => $page]))->assertOk()->assertSee($label);
            }
            foreach (UserRole::cases() as $other) {
                if ($other !== $role) {
                    $this->get(route('workspace', ['role' => $other->value, 'page' => 'dashboard']))->assertForbidden();
                }
            }
            $this->get(route('workspace', ['role' => $role->value, 'page' => 'invented-page']))->assertForbidden();
        }
    }

    public function test_editor_cannot_open_admin_page_under_its_own_role_prefix(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Editor]))->get('/workspace/editor/users')->assertForbidden();
        $this->get('/workspace/editor/activity-history')->assertForbidden();
    }

    public function test_social_media_sees_only_its_assigned_campus_in_shell(): void
    {
        $this->seed(CampusSeeder::class);
        $user = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $user->campuses()->attach(Campus::where('code', 'UBSI')->sole());
        $this->actingAs($user)->get('/workspace/admin-social-media/dashboard')->assertOk()->assertSee('UBSI')->assertDontSee('>UNM<', false)->assertDontSee('>CU<', false);
    }

    public function test_super_admin_can_read_real_login_activity(): void
    {
        $user = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/workspace/super-admin/activity-history')->assertOk()->assertSee($user->name)->assertSee('Berhasil');
    }
}
