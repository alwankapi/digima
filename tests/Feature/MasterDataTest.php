<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Platform;
use App\Models\Talent;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_super_admin_can_manage_master_data_and_talent_campus_assignment(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $campus = Campus::factory()->create(['code' => 'UNM']);

        $this->actingAs($admin)->post(route('master-data.store', 'content-types'), ['name' => 'Reels'])->assertRedirect(route('master-data.index', ['category' => 'content-types']));
        $type = ContentType::where('name', 'Reels')->sole();
        $this->patch(route('master-data.update', ['category' => 'content-types', 'record' => $type]), ['name' => 'Video Reels'])->assertRedirect();
        $this->actingAs($admin)->post(route('master-data.store', 'talents'), ['name' => 'Aulia Pratama', 'campus_id' => $campus->id])->assertRedirect();

        $this->assertDatabaseHas('content_types', ['name' => 'Video Reels']);
        $this->assertDatabaseHas('talents', ['name' => 'Aulia Pratama', 'campus_id' => $campus->id]);
        $this->actingAs($admin)->get(route('master-data.index', ['category' => 'talents', 'campus' => $campus->id]))->assertOk()->assertSee('Aulia Pratama')->assertSee('UNM');
    }

    public function test_master_data_enforces_unique_names_and_role_access(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        ContentPillar::factory()->create(['name' => 'Education']);
        Platform::factory()->create(['name' => 'Instagram']);
        Talent::factory()->create();

        $this->actingAs($admin)->post(route('master-data.store', 'content-pillars'), ['name' => 'Education'])->assertSessionHasErrors('name');
        $this->actingAs($editor)->get(route('master-data.index'))->assertForbidden();
        $this->actingAs($editor)->delete(route('master-data.destroy', ['category' => 'platforms', 'record' => Platform::first()]))->assertForbidden();
    }
}
