<?php

namespace App;

use App\Models\Campus;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Platform;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DashboardFilters
{
    public static function validate(Request $request): array
    {
        $filters = $request->validate([
            'period' => ['nullable', 'in:all,weekly,monthly,yearly,custom'],
            'start_date' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d'],
            'end_date' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'campus' => ['nullable', 'integer', 'exists:campuses,id', Rule::when($request->user()->role === UserRole::AdminSocialMedia, Rule::in($request->user()->campuses()->pluck('campuses.id')->all()))],
            'section' => ['nullable', 'in:DIGIMA,Task Force,Marcom,none'],
            'pillar' => ['nullable', 'integer', 'exists:content_pillars,id'],
            'type' => ['nullable', 'integer', 'exists:content_types,id'],
            'platform' => ['nullable', 'integer', 'exists:platforms,id'],
            'editor' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Editor->value)],
            'priority' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(array_column(ContentStatus::cases(), 'value'))],
        ]);
        $filters['period'] ??= 'all';

        return $filters;
    }

    public static function options(User $user): array
    {
        return [
            'campuses' => ($user->role === UserRole::AdminSocialMedia ? $user->campuses() : Campus::query())->orderBy('code')->get(),
            'pillars' => ContentPillar::orderBy('name')->get(),
            'types' => ContentType::orderBy('name')->get(),
            'platforms' => Platform::orderBy('name')->get(),
            'editors' => User::where('role', UserRole::Editor)->when($user->role === UserRole::Editor, fn ($query) => $query->whereKey($user->id))->orderBy('name')->get(),
        ];
    }

    public static function range(array $filters, string $dateColumn = 'draft_date'): array
    {
        if (($filters['period'] ?? 'all') === 'all') {
            $minimum = DB::table('contents')->whereNotNull($dateColumn)->min($dateColumn);
            $maximum = DB::table('contents')->whereNotNull($dateColumn)->max($dateColumn);

            return $minimum && $maximum
                ? [Carbon::parse($minimum)->startOfDay(), Carbon::parse($maximum)->endOfDay()]
                : [today()->startOfDay(), today()->endOfDay()];
        }

        return match ($filters['period'] ?? 'all') {
            'weekly' => [today()->startOfWeek(), today()->endOfWeek()->startOfDay()],
            'yearly' => [today()->startOfYear(), today()->endOfYear()->startOfDay()],
            'custom' => [Carbon::parse($filters['start_date']), Carbon::parse($filters['end_date'])],
            default => [today()->startOfMonth(), today()->endOfMonth()->startOfDay()],
        };
    }

    public static function apply(Builder $query, array $filters, string $dateColumn = 'draft_date'): Builder
    {
        if ($filters === []) {
            return $query;
        }
        if (($filters['period'] ?? 'all') !== 'all') {
            [$start, $end] = self::range($filters);
            $query->whereDate($dateColumn, '>=', $start)->whereDate($dateColumn, '<=', $end);
        }
        foreach (['campus' => 'campus_id', 'pillar' => 'content_pillar_id', 'type' => 'content_type_id', 'status' => 'status', 'editor' => 'editor_id'] as $filter => $column) {
            if ($value = $filters[$filter] ?? null) {
                $query->where('contents.'.$column, $value);
            }
        }
        if ($section = $filters['section'] ?? null) {
            $section === 'none' ? $query->whereNull('section') : $query->where('section', $section);
        }
        if ($platform = $filters['platform'] ?? null) {
            $query->whereHas('platforms', fn ($query) => $query->whereKey($platform));
        }
        if (isset($filters['priority'])) {
            $query->where('is_priority', (bool) $filters['priority']);
        }

        return $query;
    }
}
