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
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public static function masterDataCategories(): array
    {
        return [
            ['content-types', ContentType::class],
            ['content-pillars', ContentPillar::class],
            ['talents', Talent::class],
            ['platforms', Platform::class],
        ];
    }

    #[DataProvider('masterDataCategories')]
    public function test_super_admin_can_open_forms_and_complete_crud(string $category, string $model): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $campus = Campus::factory()->create();
        $payload = ['name' => 'Data baru'];
        if ($category === 'talents') {
            $payload['campus_id'] = $campus->id;
        }

        $this->actingAs($admin)->get(route('master-data.create', $category))
            ->assertOk()->assertSee('name="name"', false)
            ->assertSee('aria-invalid="false"', false);
        $this->post(route('master-data.store', $category), $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        $record = $model::where('name', 'Data baru')->sole();
        $this->get(route('master-data.index', ['category' => $category]))
            ->assertOk()->assertSee('Data baru');
        $this->get(route('master-data.edit', [$category, $record]))
            ->assertOk()->assertSee('value="Data baru"', false)
            ->assertSee('value="PATCH"', false);
        $payload['name'] = 'Data diperbarui';
        $this->patch(route('master-data.update', [$category, $record]), $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Data diperbarui', $record->fresh()->name);
        $this->delete(route('master-data.destroy', [$category, $record]))->assertRedirect();
        $this->assertNull($record->fresh());
    }

    public function test_master_data_form_renders_validation_errors(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $this->actingAs($admin)->from(route('master-data.create', 'talents'))
            ->post(route('master-data.store', 'talents'), ['name' => '', 'campus_id' => ''])
            ->assertRedirect(route('master-data.create', 'talents'))
            ->assertSessionHasErrors(['name', 'campus_id']);
        $this->withViewErrors(['name' => 'Nama wajib diisi.', 'campus_id' => 'Kampus wajib dipilih.'])
            ->view('master-data.form', [
                'title' => 'Tambah Talent',
                'page' => 'master-data',
                'category' => 'talents',
                'definition' => ['singular' => 'Talent'],
                'record' => new Talent,
                'campuses' => collect(),
            ])
            ->assertSee('Nama wajib diisi.')->assertSee('Kampus wajib dipilih.')
            ->assertSee('aria-invalid="true"', false);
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
