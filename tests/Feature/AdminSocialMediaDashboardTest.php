<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Campus;
use App\Models\Content;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminSocialMediaDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 10, 24)->startOfDay());
    }

    public function test_workspace_counts_and_publications_are_scoped_to_assigned_campuses(): void
    {
        $user = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create();
        $user->campuses()->attach($campus);
        $ready = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Done, 'publication_date' => null]);
        $late = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Scheduled, 'publication_date' => today()->subDay(), 'is_priority' => true]);
        $today = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Scheduled, 'publication_date' => today()]);
        $lastDay = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Done, 'publication_date' => today()->addDays(7)]);
        Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Scheduled, 'publication_date' => today()->addDays(8)]);
        Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Uploaded, 'publication_date' => today()->subDay()]);
        $production = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::OnProgress]);
        $foreign = Content::factory()->create(['status' => ContentStatus::Scheduled, 'publication_date' => today()]);

        $this->actingAs($user)->get(route('admin-social-media.dashboard'))
            ->assertOk()->assertViewIs('dashboard.admin-social-media')
            ->assertSee('Perlu Tindakan — Publikasi Konten')
            ->assertSee('1 konten melewati tanggal publikasi.')
            ->assertDontSee('Workspace Kampus')->assertSee($ready->title)->assertSee($campus->name)
            ->assertSeeInOrder(['Siap Publikasi', 'Monitoring Publikasi', 'Jadwal Mendatang'])
            ->assertDontSee($production->title)->assertDontSee($foreign->title)
            ->assertViewHas('dashboardData', function (array $data) use ($campus, $late, $today, $lastDay): bool {
                $this->assertSame(['ready' => 2, 'scheduled' => 3, 'uploaded' => 1, 'overdue' => 1], $data['counts']);
                $this->assertEquals(6, $data['campusCounts'][$campus->id]);
                $this->assertSame($late->id, $data['queue']->first()->id);
                $this->assertCount(5, $data['queue']);
                $this->assertSame([$today->id, $lastDay->id], $data['upcoming']->modelKeys());

                return true;
            });
    }

    public function test_overdue_action_opens_late_done_and_scheduled_content_only(): void
    {
        $user = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create();
        $user->campuses()->attach($campus);
        $lateTaskForce = Content::factory()->create(['campus_id' => $campus->id, 'section' => 'Task Force', 'status' => ContentStatus::Done, 'publication_date' => today()->subDay()]);
        $lateScheduled = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Scheduled, 'publication_date' => today()->subDays(2)]);
        $future = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Scheduled, 'publication_date' => today()->addDay()]);
        $today = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Scheduled, 'publication_date' => today()]);
        $unscheduled = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Done, 'publication_date' => null]);
        $uploaded = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Uploaded, 'publication_date' => today()->subDay()]);
        $foreign = Content::factory()->create(['status' => ContentStatus::Done, 'publication_date' => today()->subDay()]);
        $dashboard = $this->actingAs($user)->get(route('admin-social-media.dashboard'));
        $dashboard->assertOk()->assertSee('2 konten melewati tanggal publikasi.');
        $this->assertSame(1, preg_match('/href="([^"]+)"[^>]*>Periksa Link Upload<\/a>/', $dashboard->getContent(), $matches));

        $response = $this->get(html_entity_decode($matches[1]));

        $response->assertOk()
            ->assertSee($lateTaskForce->title)->assertSee($lateScheduled->title)
            ->assertDontSee($future->title)->assertDontSee($today->title)
            ->assertDontSee($unscheduled->title)->assertDontSee($uploaded->title)->assertDontSee($foreign->title)
            ->assertViewHas('contents', fn ($contents): bool => $contents->total() === 2);
    }

    public function test_admin_without_campus_sees_empty_workspace_not_other_campus_data(): void
    {
        $user = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $content = Content::factory()->create(['status' => ContentStatus::Done]);

        $this->actingAs($user)->get(route('admin-social-media.dashboard'))->assertOk()
            ->assertSee('Belum ada kampus ditugaskan')->assertSee('Tidak ada antrean publikasi')
            ->assertDontSee($content->title)
            ->assertDontSee('Perlu Tindakan — Publikasi Konten')
            ->assertViewHas('dashboardData', fn (array $data): bool => $data['counts'] === ['ready' => 0, 'scheduled' => 0, 'uploaded' => 0, 'overdue' => 0]);
    }

    #[DataProvider('campusIdentities')]
    public function test_single_campus_dashboard_displays_assigned_identity(string $code, string $logo): void
    {
        $user = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create(['code' => $code, 'name' => 'Kampus '.$code]);
        $user->campuses()->attach($campus);

        $this->actingAs($user)->get(route('admin-social-media.dashboard'))
            ->assertOk()
            ->assertSee('Kampus '.$code)
            ->assertSee(asset($logo), false)
            ->assertSee('Workspace publikasi kampus Anda');
    }

    public static function campusIdentities(): array
    {
        return [
            'UBSI' => ['UBSI', 'images/campuses/ubsi.png'],
            'UNM' => ['UNM', 'images/campuses/unm.png'],
            'CU' => ['CU', 'images/campuses/cu.png'],
        ];
    }

    public function test_multiple_campuses_display_shared_workspace_without_campus_panel(): void
    {
        $user = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campuses = collect(['UBSI', 'UNM'])->map(fn (string $code): Campus => Campus::factory()->create(['code' => $code]));
        $user->campuses()->attach($campuses->pluck('id'));

        $this->actingAs($user)->get(route('admin-social-media.dashboard'))
            ->assertOk()
            ->assertSee('Satu ruang, semua kampus Anda.')
            ->assertSee('2 kampus penugasan')
            ->assertDontSee('Workspace Kampus')
            ->assertDontSee('Workspace publikasi kampus Anda');
    }

    public function test_unknown_campus_displays_name_without_borrowing_another_campus_logo(): void
    {
        $user = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create(['code' => 'NEW', 'name' => 'Kampus Baru']);
        $user->campuses()->attach($campus);

        $this->actingAs($user)->get(route('admin-social-media.dashboard'))
            ->assertOk()
            ->assertSee('Kampus Baru')
            ->assertSee('Workspace publikasi kampus Anda')
            ->assertDontSee('images/campuses/');
    }

    public function test_dashboard_requires_login_and_correct_role(): void
    {
        $this->get(route('admin-social-media.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => UserRole::Editor]))
            ->get(route('admin-social-media.dashboard'))->assertForbidden();
    }
}
