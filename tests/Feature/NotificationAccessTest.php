<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationAccessTest extends TestCase
{
    use RefreshDatabase;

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
