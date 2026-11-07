<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\ActivityLog;
use App\Models\Campus;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Platform;
use App\Models\Talent;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContentPlanningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    #[DataProvider('contentOrigins')]
    public function test_content_list_and_detail_show_creator_origin(?string $affiliation, ?string $section, string $label): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner, 'affiliation' => $affiliation]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'section' => $section]);

        $this->actingAs($planner)->get(route('content-planning.index'))
            ->assertOk()->assertSeeText($label);
        $this->get(route('content-planning.show', $content))
            ->assertOk()->assertSeeText($label);
    }

    public function test_internal_content_has_no_origin_badge_or_visible_content_code(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner, 'affiliation' => null]);
        $content = Content::factory()->create(['planner_id' => $planner->id]);

        $this->actingAs($planner)->get(route('content-planning.index'))
            ->assertOk()->assertDontSee('rankpillar-badge', false)->assertDontSeeText($content->content_code);
        $this->get(route('content-planning.show', $content))
            ->assertOk()->assertDontSee('rankpillar-badge', false)->assertDontSeeText($content->content_code);
    }

    public function test_detail_tabs_separate_information_review_and_content_activity(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'brief' => 'Brief khusus perencanaan']);
        $other = Content::factory()->create();
        ActivityLog::factory()->create([
            'subject_type' => 'content', 'subject_id' => $content->id,
            'actor_id' => $planner->id, 'action' => 'updated',
            'properties' => ['comment' => 'Aktivitas konten terpilih'],
        ]);
        ActivityLog::factory()->create([
            'subject_type' => 'content', 'subject_id' => $other->id,
            'properties' => ['comment' => 'Aktivitas konten lain'],
        ]);

        $this->actingAs($planner)->get(route('content-planning.show', $content))
            ->assertOk()->assertSeeText('Informasi Utama')->assertSeeText('Activity History')
            ->assertSeeText('Brief khusus perencanaan')->assertDontSeeText('Aktivitas konten terpilih');
        $this->get(route('content-planning.show', ['content' => $content, 'tab' => 'review']))
            ->assertOk()->assertSeeText('Informasi Review')->assertDontSeeText('Brief khusus perencanaan');
        $this->get(route('content-planning.show', ['content' => $content, 'tab' => 'history']))
            ->assertOk()->assertSeeText('Aktivitas konten terpilih')
            ->assertDontSeeText('Aktivitas konten lain')->assertDontSeeText('Brief khusus perencanaan');
    }

    public function test_list_has_requested_columns_and_content_action_menu(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id]);

        $this->actingAs($planner)->get(route('content-planning.index'))->assertOk()
            ->assertSeeInOrder(['Tema Konten', 'Kampus', 'Bagian', '>Pillar', '>Jenis', '>Status', '>Deadline', '>Aksi'], false)
            ->assertSee('popovertarget="content-actions-'.$content->id.'"', false)
            ->assertSeeText('Detail Konten')->assertSeeText('Edit Konten')
            ->assertSeeText('Jadikan Prioritas')->assertSeeText('Batalkan Konten');
    }

    public function test_planner_can_set_and_remove_priority_without_changing_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'is_priority' => false]);

        $this->actingAs($planner)->patch(route('content-planning.priority', $content), ['is_priority' => true])->assertRedirect();

        $this->assertTrue($content->fresh()->is_priority);
        $this->assertSame(ContentStatus::ToDo, $content->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $content->id, 'actor_id' => $planner->id, 'action' => 'updated']);
        $this->get(route('content-planning.index'))->assertOk()->assertSeeText('Hapus Prioritas');
        $this->patch(route('content-planning.priority', $content), ['is_priority' => false])->assertRedirect();
        $this->assertFalse($content->fresh()->is_priority);
    }

    public function test_priority_rejects_unauthorized_requests_and_invalid_input(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'is_priority' => false]);
        $url = route('content-planning.priority', $content);

        $this->patch($url, ['is_priority' => true])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => UserRole::Editor]))->patch($url, ['is_priority' => true])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::ContentPlanner]))->patch($url, ['is_priority' => true])->assertForbidden();
        $this->actingAs($planner)->patch($url, ['is_priority' => 'invalid'])->assertSessionHasErrors('is_priority');
        $this->assertFalse($content->fresh()->is_priority);
        $this->assertDatabaseMissing('activity_logs', ['subject_id' => $content->id, 'action' => 'updated']);
    }

    public function test_priority_rejects_non_to_do_and_marcom_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $this->actingAs($planner);
        foreach (ContentStatus::cases() as $status) {
            if ($status === ContentStatus::ToDo) {
                continue;
            }
            $content = Content::factory()->create(['planner_id' => $planner->id, 'status' => $status]);
            $this->patch(route('content-planning.priority', $content), ['is_priority' => true])->assertUnprocessable();
            $this->assertFalse($content->fresh()->is_priority);
        }
        $marcom = Content::factory()->create(['planner_id' => $planner->id, 'section' => 'Marcom']);
        $this->patch(route('content-planning.priority', $marcom), ['is_priority' => true])->assertUnprocessable();
        $this->assertFalse($marcom->fresh()->is_priority);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public static function contentOrigins(): array
    {
        return [
            'rankpillar without section' => ['Rankpillar', null, 'rankpillar'],
            'rankpillar legacy section' => ['Rankpillar', 'DIGIMA', 'rankpillar'],
        ];
    }

    public function test_talent_must_match_campus_on_create_and_update(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $talent = Talent::factory()->create();
        $otherCampus = Campus::factory()->create();
        $data = [
            'title' => 'Konten dengan talent kampus',
            'campus_id' => $otherCampus->id,
            'talent_id' => $talent->id,
            'section' => 'DIGIMA',
            'content_pillar_id' => ContentPillar::factory()->create()->id,
            'content_type_id' => ContentType::factory()->create()->id,
            'platforms' => [Platform::factory()->create()->id],
            'draft_date' => now()->toDateString(),
            'production_deadline' => now()->addWeek()->toDateString(),
        ];

        $this->actingAs($planner)->post(route('content-planning.store'), $data)->assertSessionHasErrors('talent_id');
        $this->assertDatabaseMissing('contents', ['title' => $data['title']]);

        $data['campus_id'] = $talent->campus_id;
        $this->post(route('content-planning.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $content = Content::where('title', $data['title'])->sole();
        $this->assertSame($talent->id, $content->talent_id);

        $data['campus_id'] = $otherCampus->id;
        $this->patch(route('content-planning.update', $content), $data)->assertSessionHasErrors('talent_id');
        $this->assertSame($talent->campus_id, $content->fresh()->campus_id);

        $otherTalent = Talent::factory()->create(['campus_id' => $otherCampus->id]);
        $data['talent_id'] = $otherTalent->id;
        $this->patch(route('content-planning.update', $content), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($otherTalent->id, $content->fresh()->talent_id);

        $data['talent_id'] = null;
        $this->patch(route('content-planning.update', $content), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNull($content->fresh()->talent_id);
    }

    public function test_content_planner_can_create_and_only_see_own_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $otherPlanner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $campus = Campus::factory()->create();
        $pillar = ContentPillar::factory()->create();
        $type = ContentType::factory()->create();
        $platform = Platform::factory()->create();
        $other = Content::factory()->create(['planner_id' => $otherPlanner->id]);

        $this->actingAs($planner)->post(route('content-planning.store'), ['title' => 'Tema konten kampus', 'campus_id' => $campus->id, 'section' => 'DIGIMA', 'content_pillar_id' => $pillar->id, 'content_type_id' => $type->id, 'platforms' => [$platform->id], 'draft_date' => now()->toDateString(), 'production_deadline' => now()->addWeek()->toDateString(), 'is_priority' => true])->assertRedirect(route('content-planning.index'));
        $content = Content::where('title', 'Tema konten kampus')->sole();
        $this->assertSame($planner->id, $content->planner_id);
        $this->assertTrue($content->is_priority);
        $this->assertTrue($content->platforms->contains($platform));
        $this->actingAs($planner)->get(route('content-planning.index'))->assertOk()->assertSee($content->title)->assertDontSee($other->title);
        $this->get(route('content-planning.show', $other))->assertForbidden();
    }

    public function test_rankpillar_content_has_no_section_and_keeps_production_workflow(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner, 'affiliation' => 'Rankpillar']);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $data = [
            'title' => 'Konten Rankpillar',
            'campus_id' => Campus::factory()->create()->id,
            'content_pillar_id' => ContentPillar::factory()->create()->id,
            'content_type_id' => ContentType::factory()->create()->id,
            'platforms' => [Platform::factory()->create()->id],
            'draft_date' => '2026-10-23',
            'production_deadline' => '2026-10-30',
        ];
        $this->actingAs($planner)->get(route('content-planning.create'))->assertOk()->assertDontSee('<select name="section"', false);
        $this->post(route('content-planning.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $content = Content::where('title', $data['title'])->sole();
        $this->assertNull($content->section);
        $this->get(route('content-planning.show', $content))->assertOk()->assertSee(route('content-planning.filmed', $content));
        $this->post(route('content-planning.filmed', $content))->assertRedirect();
        $this->assertSame(ContentStatus::Filmed, $content->fresh()->status);
        $this->get(route('content-planning.edit', $content))->assertOk()->assertDontSee('<select name="section"', false)->assertSee('name="editor_id"', false);
        $this->patch(route('content-planning.update', $content), array_merge($data, ['section' => 'Marcom', 'editor_id' => $editor->id]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNull($content->fresh()->section);
        $this->assertSame($editor->id, $content->fresh()->editor_id);
        $this->actingAs($editor)->get(route('my-tasks.index'))->assertOk()->assertSee($content->title);
        $this->patch(route('my-tasks.update', $content), ['production_result_url' => 'https://drive.google.com/file/d/rankpillar-result/view'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(ContentStatus::ForReview, $content->fresh()->status);
        $this->actingAs($planner)->get(route('content-planning.review'))->assertOk()->assertSee($content->title);
    }

    public function test_rankpillar_edit_preserves_existing_section(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner, 'affiliation' => 'Rankpillar']);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'section' => 'DIGIMA']);
        $this->actingAs($planner)->patch(route('content-planning.update', $content), [
            'title' => 'Judul diperbarui',
            'campus_id' => $content->campus_id,
            'content_pillar_id' => $content->content_pillar_id,
            'content_type_id' => $content->content_type_id,
            'platforms' => [Platform::factory()->create()->id],
            'draft_date' => '2026-10-23',
            'production_deadline' => '2026-10-30',
            'section' => 'Marcom',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('DIGIMA', $content->fresh()->section);
        $this->assertSame('Judul diperbarui', $content->fresh()->title);
    }

    public function test_other_planners_still_require_section(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner, 'affiliation' => null]);
        $this->actingAs($planner)->get(route('content-planning.create'))->assertOk()->assertSee('<select name="section"', false);
        $this->post(route('content-planning.store'), [])->assertSessionHasErrors('section');
    }

    public function test_task_force_is_not_available_on_create_or_update(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner, 'affiliation' => null]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'section' => 'DIGIMA']);
        $data = [
            'title' => 'Bagian tidak valid',
            'campus_id' => $content->campus_id,
            'section' => 'Task Force',
            'content_pillar_id' => $content->content_pillar_id,
            'content_type_id' => $content->content_type_id,
            'platforms' => [Platform::factory()->create()->id],
            'draft_date' => '2026-10-23',
            'production_deadline' => '2026-10-30',
        ];

        $this->actingAs($planner)->get(route('content-planning.create'))
            ->assertOk()->assertSee('DIGIMA')->assertSee('Marcom')->assertDontSee('Task Force');
        $this->get(route('content-planning.edit', $content))
            ->assertOk()->assertSee('DIGIMA')->assertSee('Marcom')->assertDontSee('Task Force');
        $this->post(route('content-planning.store'), $data)->assertSessionHasErrors('section');
        $this->assertDatabaseMissing('contents', ['title' => $data['title']]);
        $this->patch(route('content-planning.update', $content), $data)->assertSessionHasErrors('section');
        $this->assertSame('DIGIMA', $content->fresh()->section);
    }

    public function test_non_content_planner_cannot_access_content_planning(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $this->actingAs($editor)->get(route('content-planning.index'))->assertForbidden();
    }
}
