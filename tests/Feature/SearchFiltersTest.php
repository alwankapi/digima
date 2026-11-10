<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Campus;
use App\Models\Content;
use App\Models\ContentType;
use App\Models\Talent;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SearchFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /** @return array<string, array{string, UserRole, string}> */
    public static function contentSearches(): array
    {
        $cases = [];
        foreach ([
            'content-planning.index' => UserRole::ContentPlanner,
            'content-planning.review' => UserRole::ContentPlanner,
            'my-tasks.index' => UserRole::Editor,
            'task-force.index' => UserRole::TaskForce,
            'admin-social-media.index' => UserRole::AdminSocialMedia,
            'publish-calendar.index' => UserRole::ContentPlanner,
        ] as $route => $role) {
            foreach (['kampus', 'KAMPUS', 'kAmPuS', '0', '  kampus  ', 'absent'] as $search) {
                $cases[$route.' '.$search] = [$route, $role, $search];
            }
        }

        return $cases;
    }

    #[DataProvider('contentSearches')]
    public function test_content_search_ignores_case_and_keeps_access_scope(string $route, UserRole $role, string $search): void
    {
        $user = User::factory()->create(['role' => $role]);
        $campus = Campus::factory()->create();
        $user->campuses()->attach($campus);
        $attributes = [
            'title' => 'Kampus 0 Digital',
            'planner_id' => $user->id,
            'editor_id' => $user->id,
            'task_force_id' => $user->id,
            'campus_id' => $campus->id,
            'section' => $role === UserRole::TaskForce ? 'Task Force' : 'DIGIMA',
            'status' => match ($route) {
                'content-planning.review' => ContentStatus::ForReview,
                'my-tasks.index' => ContentStatus::OnProgress,
                default => ContentStatus::Done,
            },
            'publication_date' => now(),
        ];
        $match = Content::factory()->create($attributes);
        Content::factory()->create(array_replace($attributes, ['title' => 'Unrelated item', 'content_code' => 'CNT-UNRELATED']));
        Content::factory()->create([
            'title' => 'Kampus 0 Private',
            'status' => $attributes['status'],
            'publication_date' => now(),
        ]);

        $response = $this->actingAs($user)->get(route($route, ['search' => $search]));

        $response->assertOk()->assertViewHas('contents', fn ($contents) => $contents->pluck('id')->all() === ($search === 'absent' ? [] : [$match->id]));
        if ($route === 'content-planning.index') {
            $response->assertDontSee('data-auto-filter', false)
                ->assertSee('type="submit" data-filter-done', false);
        } else {
            $response->assertSee('data-auto-filter', false);
        }
        $response->assertDontSee('Terapkan Filter');
    }

    public function test_user_search_matches_partial_name_and_email_without_case_sensitivity(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $match = User::factory()->create(['name' => 'Nadia Planner', 'email' => 'nadia@example.test', 'role' => UserRole::ContentPlanner]);
        User::factory()->create(['name' => 'Nadia Editor', 'role' => UserRole::Editor]);

        foreach (['aDiA', 'NADIA@EXAMPLE'] as $search) {
            $this->actingAs($admin)->get(route('users.index', ['search' => $search, 'role' => UserRole::ContentPlanner->value]))
                ->assertOk()->assertViewHas('users', fn ($users) => $users->pluck('id')->all() === [$match->id]);
        }
    }

    public function test_master_data_search_matches_name_and_talent_campus_without_case_sensitivity(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $type = ContentType::factory()->create(['name' => 'Video Digital']);
        ContentType::factory()->create(['name' => 'Poster']);
        $campus = Campus::factory()->create(['code' => 'UBSI']);
        $talent = Talent::factory()->create(['name' => 'Nadia', 'campus_id' => $campus->id]);

        $this->actingAs($admin)->get(route('master-data.index', ['search' => 'vIdEo']))
            ->assertOk()->assertViewHas('records', fn ($records) => $records->pluck('id')->all() === [$type->id]);
        $this->get(route('master-data.index', ['category' => 'talents', 'search' => 'ubsi']))
            ->assertOk()->assertViewHas('records', fn ($records) => $records->pluck('id')->all() === [$talent->id]);
    }

    public function test_calendar_search_matches_code_without_case_sensitivity(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'content_code' => 'CNT-ABC123', 'publication_date' => now()]);
        Content::factory()->create(['content_code' => 'CNT-ABC124', 'publication_date' => now()]);

        $this->actingAs($planner)->get(route('publish-calendar.index', ['search' => 'cnt-abc']))
            ->assertOk()->assertViewHas('contents', fn ($contents) => $contents->pluck('id')->all() === [$content->id]);
    }
}
