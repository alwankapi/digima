<?php

namespace Tests\Feature;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_content_planner_sees_three_campus_folders_with_direct_drive_links(): void
    {
        $user = User::factory()->create(['role' => UserRole::ContentPlanner]);

        $response = $this->actingAs($user)->get(route('asset-library.index'));

        $response->assertOk()
            ->assertSeeInOrder(['Kumpulan asset UBSI', 'Kumpulan asset UNM', 'Kumpulan asset CU'])
            ->assertSee('href="https://drive.google.com/drive/folders/1xVzXdmztoOdgp4hnYplFgozR1X_8sbqF?usp=sharing"', false)
            ->assertSee('href="https://drive.google.com/drive/folders/1IQYz8AABf4v3xEoE-mXkjNtWGhIoXJr9?usp=sharing"', false)
            ->assertSee('href="https://drive.google.com/drive/folders/1Cr7Dt1fNqRuoi3LWUAyqd656qvGoo4M-?usp=sharing"', false)
            ->assertSee('href="'.route('asset-library.index').'"', false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('asset-library.index'))->assertRedirect(route('login'));
    }

    public function test_other_roles_cannot_open_asset_library(): void
    {
        foreach ([UserRole::SuperAdmin, UserRole::Editor, UserRole::AdminSocialMedia, UserRole::TaskForce] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('asset-library.index'))->assertForbidden();
        }
    }
}
