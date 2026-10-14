<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DevelopmentUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DevelopmentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_five_accounts_and_is_safe_to_repeat(): void
    {
        config(['digima.development_password' => 'initial-dev-password']);
        $this->seed(DevelopmentUserSeeder::class);
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('campuses', 3);
        $this->assertDatabaseCount('campus_user', 1);
        $admin = User::where('email', 'super-admin@digima.test')->sole();
        $admin->forceFill(['password' => 'changed-dev-password', 'name' => 'Nama Tetap'])->save();
        $this->seed(DevelopmentUserSeeder::class);
        $this->assertDatabaseCount('users', 5);
        $this->assertSame('Nama Tetap', $admin->fresh()->name);
        $this->assertTrue(Hash::check('changed-dev-password', $admin->fresh()->password));
    }

    public function test_seeder_refuses_an_unspecified_password(): void
    {
        config(['digima.development_password' => null]);
        $this->expectException(\RuntimeException::class);
        $this->seed(DevelopmentUserSeeder::class);
    }

    public function test_seeder_refuses_production(): void
    {
        $this->app->instance('env', 'production');
        config(['digima.development_password' => 'initial-dev-password']);
        $this->expectException(\RuntimeException::class);
        $this->artisan('db:seed', ['--class' => DevelopmentUserSeeder::class, '--force' => true]);
    }
}
