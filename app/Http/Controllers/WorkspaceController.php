<?php

namespace App\Http\Controllers;

use App\ContentStatus;
use App\Models\Content;
use App\Models\LoginActivity;
use App\UserRole;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function __invoke(Request $request, string $role, string $page = 'dashboard'): View
    {
        $menu = $request->user()->role->menu();
        abort_unless(array_key_exists($page, $menu), 403);
        $activities = null;
        $dashboardData = null;

        if ($page === 'activity-history') {
            abort_unless($request->user()->role === UserRole::SuperAdmin, 403);
            $activities = LoginActivity::query()->latest('logged_in_at')->latest('id')->paginate(15);
        } elseif ($page === 'dashboard' && $request->user()->role === UserRole::ContentPlanner) {
            $dashboardData = $this->getDashboardData($request->user()->id);
        }

        return view('workspace', ['user' => $request->user(), 'title' => $menu[$page], 'page' => $page, 'activities' => $activities, 'dashboardData' => $dashboardData]);
    }

    private function getDashboardData(int $plannerId): array
    {
        $today = now()->startOfDay();
        $nextWeek = $today->clone()->addDays(7);

        $query = Content::query()->where('planner_id', $plannerId);
        $all = $query->get();

        $counts = [
            'total' => $all->count(),
            'on_progress' => $all->where('status', ContentStatus::OnProgress)->count(),
            'for_review' => $all->where('status', ContentStatus::ForReview)->count(),
            'revision' => $all->where('status', ContentStatus::Revision)->count(),
            'soon' => $all
                ->whereBetween('production_deadline', [$today, $nextWeek])
                ->whereNotIn('status', [ContentStatus::Done, ContentStatus::Canceled])
                ->count(),
            'overdue' => $all
                ->where('production_deadline', '<', $today)
                ->whereNotIn('status', [ContentStatus::Done, ContentStatus::Canceled, ContentStatus::Scheduled])
                ->count(),
        ];

        $recent = $query->with(['campus', 'pillar', 'type'])
            ->latest('updated_at')
            ->limit(10)
            ->get();

        return compact('counts', 'recent');
    }
}
