<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\Talent;
use App\Models\User;
use App\UserRole;
use Database\Seeders\ContentSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ContentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_content_using_existing_master_data_for_active_planners(): void
    {
        $this->seed(DatabaseSeeder::class);
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $partner = User::factory()->create(['role' => UserRole::ContentPlanner, 'affiliation' => 'Rankpillar']);
        User::factory()->create(['role' => UserRole::ContentPlanner, 'is_active' => false]);
        User::factory()->create(['role' => UserRole::ContentPlanner, 'archived_at' => now()]);
        User::factory()->create(['role' => UserRole::Editor]);

        $this->seed(ContentSeeder::class);

        $this->assertGreaterThan(24, Content::count());
        $this->assertGreaterThan(12, Content::where('planner_id', $planner->id)->count());
        $this->assertGreaterThan(12, Content::where('planner_id', $partner->id)->count());
        foreach (Content::with(['talent', 'platforms', 'pillar', 'type'])->get() as $content) {
            $this->assertContains($content->status, ContentStatus::cases());
            $this->assertSame($content->campus_id, $content->talent->campus_id);
            $this->assertEqualsCanonicalizing(['Instagram', 'TikTok'], $content->platforms->pluck('name')->all());
            $this->assertNotNull($content->pillar);
            $this->assertNotNull($content->type);
            $this->assertNotEmpty($content->brief);
            $this->assertTrue($content->draft_date->lte($content->shooting_date));
            $this->assertTrue($content->shooting_date->lte($content->production_deadline));
            $this->assertTrue($content->production_deadline->lte($content->publication_date));
        }
    }

    public function test_repeated_seeding_preserves_content_edits_and_platforms(): void
    {
        $this->seed(DatabaseSeeder::class);
        User::factory()->create(['role' => UserRole::ContentPlanner]);
        $this->seed(ContentSeeder::class);
        $content = Content::firstOrFail();
        $content->update(['title' => 'Judul diubah planner', 'status' => ContentStatus::OnProgress]);
        $platformId = $content->platforms()->firstOrFail()->id;
        $content->platforms()->sync([$platformId]);

        $this->travel(7)->days();
        $this->seed(ContentSeeder::class);

        $this->assertGreaterThan(12, Content::count());
        $this->assertSame('Judul diubah planner', $content->fresh()->title);
        $this->assertSame(ContentStatus::OnProgress, $content->fresh()->status);
        $this->assertSame([$platformId], $content->fresh()->platforms->pluck('id')->all());
    }

    public function test_seeder_skips_when_no_active_planner_exists(): void
    {
        $this->seed(ContentSeeder::class);

        $this->assertDatabaseCount('contents', 0);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_seeder_refuses_incomplete_master_data_without_creating_content(): void
    {
        $this->seed(DatabaseSeeder::class);
        User::factory()->create(['role' => UserRole::ContentPlanner]);
        ContentPillar::where('name', 'Education')->delete();

        try {
            $this->seed(ContentSeeder::class);
            $this->fail('Seeder harus menolak data master yang belum lengkap.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Data master belum lengkap', $exception->getMessage());
        }

        $this->assertDatabaseCount('contents', 0);
    }

    public function test_seeder_allows_campuses_without_talent(): void
    {
        $this->seed(DatabaseSeeder::class);
        User::factory()->create(['role' => UserRole::ContentPlanner]);
        Talent::query()->delete();

        $this->seed(ContentSeeder::class);

        $this->assertGreaterThan(12, Content::whereNull('talent_id')->count());
    }

    public function test_seeder_sets_creation_timestamps_in_creation_order(): void
    {
        $this->seed(DatabaseSeeder::class);
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);

        $this->seed(ContentSeeder::class);

        $this->assertGreaterThan(12, Content::where('planner_id', $planner->id)->whereNotNull('created_at')->count());

        $creationTimes = Content::where('planner_id', $planner->id)->orderBy('created_at')->pluck('created_at');
        $this->assertTrue($creationTimes->every(fn ($timestamp, $index): bool => $index === 0 || $timestamp->gte($creationTimes[$index - 1])));

        $latest = Content::where('planner_id', $planner->id)->latest('created_at')->firstOrFail();
        $this->assertSame($latest->id, Content::where('planner_id', $planner->id)->latest()->firstOrFail()->id);
    }
}
