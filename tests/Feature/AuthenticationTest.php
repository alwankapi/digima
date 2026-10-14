<?php

namespace Tests\Feature;

use App\Models\LoginActivity;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_login_page_uses_the_reference_and_email_credentials(): void
    {
        $this->get('/login')->assertOk()->assertSee('Selamat Datang di DIGIMA')->assertSee('images/digima-logo.png')->assertDontSee('Email atau Username');
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_each_active_role_can_login_and_is_redirected_to_its_own_dashboard(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->post('/login', ['email' => strtoupper($user->email), 'password' => 'password'])->assertRedirect(route('workspace', ['role' => $role->value, 'page' => 'dashboard']));
            $this->assertAuthenticatedAs($user);
            $this->assertDatabaseHas('login_activities', ['user_id' => $user->id, 'successful' => true, 'role' => $role->value]);
            $this->post('/logout')->assertRedirect('/login');
            $this->assertGuest();
        }
    }

    public function test_wrong_password_is_rejected_and_logged_without_password_data(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'secret-wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('login_activities', ['user_id' => $user->id, 'successful' => false]);
        $this->assertStringNotContainsString('secret-wrong', LoginActivity::first()->toJson());
    }

    public function test_inactive_and_unassigned_accounts_cannot_login(): void
    {
        foreach ([['is_active' => false], ['role' => null]] as $state) {
            $user = User::factory()->create($state);
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_account_and_ip_throttle_blocks_attempt_after_five_failures(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('login_activities', 5);
        RateLimiter::clear($user->email.'|127.0.0.1');
    }

    public function test_authenticated_user_is_logged_out_after_deactivation(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_malformed_email_input_returns_validation_error_instead_of_server_error(): void
    {
        $this->post('/login', ['email' => ['unexpected'], 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_requires_valid_credentials_and_logout_requires_post(): void
    {
        $this->post('/login', ['email' => 'invalid', 'password' => ''])->assertSessionHasErrors(['email', 'password']);
        $this->assertDatabaseCount('login_activities', 0);
        $this->get('/logout')->assertStatus(405);
    }
}
