<?php

namespace Tests\Feature;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_user_can_update_name_and_email(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/profile')->assertOk();
        $this->patch('/profile', ['name' => 'Nama Baru', 'email' => 'BARU@example.test'])->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru', $user->fresh()->name);
        $this->assertSame('baru@example.test', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_profile_cannot_escalate_role_or_change_access_or_password(): void
    {
        $user = User::factory()->create(['role' => UserRole::Editor]);
        $this->actingAs($user)->patch('/profile', ['name' => 'Editor', 'email' => $user->email, 'role' => 'super-admin', 'is_active' => true, 'campuses' => [1], 'affiliation' => 'Rankpillar', 'password' => 'new-password'])->assertSessionHasErrors(['role', 'is_active', 'campuses', 'affiliation', 'password']);
        $this->assertSame(UserRole::Editor, $user->fresh()->role);
    }

    public function test_duplicate_email_is_rejected_without_changing_profile(): void
    {
        $other = User::factory()->create();
        $user = User::factory()->create();
        $this->actingAs($user)->patch('/profile', ['name' => 'Changed', 'email' => $other->email])->assertSessionHasErrors('email');
        $this->assertNotSame('Changed', $user->fresh()->name);
    }
}
