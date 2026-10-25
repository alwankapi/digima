<?php

namespace App\Http\Controllers;

use App\ContentStatus;
use App\Models\ActivityLog;
use App\Models\Content;
use App\UserRole;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $dashboardData = $this->getDashboardData($user);
        $recentActivities = $this->getRecentActivities($user);

        return view('dashboard.index', [
            'title' => 'Dashboard',
            'page' => 'dashboard',
            'dashboardData' => $dashboardData,
            'recentActivities' => $recentActivities,
        ]);
    }

    private function getDashboardData($user): array
    {
        $today = now()->startOfDay();
        $nextWeek = $today->clone()->addDays(7);

        if ($user->role === UserRole::ContentPlanner) {
            $query = Content::query()->where('planner_id', $user->id);
            $all = $query->get();

            $counts = [
                'total' => $all->count(),
                'on_progress' => $all->where('status', ContentStatus::OnProgress)->count(),
                'for_review' => $all->where('status', ContentStatus::ForReview)->count(),
                'revision' => $all->where('status', ContentStatus::Revision)->count(),
                'done' => $all->where('status', ContentStatus::Done)->count(),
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
                ->limit(5)
                ->get();

            return compact('counts', 'recent');
        } elseif ($user->role === UserRole::Editor) {
            $query = Content::query()->where('editor_id', $user->id);
            $all = $query->get();

            $counts = [
                'total' => $all->count(),
                'on_progress' => $all->where('status', ContentStatus::OnProgress)->count(),
                'for_review' => $all->where('status', ContentStatus::ForReview)->count(),
                'revision' => $all->where('status', ContentStatus::Revision)->count(),
                'done' => $all->where('status', ContentStatus::Done)->count(),
                'overdue' => $all
                    ->where('production_deadline', '<', $today)
                    ->whereNotIn('status', [ContentStatus::Done, ContentStatus::Canceled])
                    ->count(),
            ];

            $recent = $query->with(['campus', 'pillar', 'type', 'planner'])
                ->latest('updated_at')
                ->limit(5)
                ->get();

            return compact('counts', 'recent');
        } elseif ($user->role === UserRole::SuperAdmin) {
            $all = Content::query()->get();
            $counts = [
                'total' => $all->count(),
                'on_progress' => $all->where('status', ContentStatus::OnProgress)->count(),
                'for_review' => $all->where('status', ContentStatus::ForReview)->count(),
                'revision' => $all->where('status', ContentStatus::Revision)->count(),
                'done' => $all->where('status', ContentStatus::Done)->count(),
                'scheduled' => $all->where('status', ContentStatus::Scheduled)->count(),
            ];

            $recent = Content::query()->with(['campus', 'pillar', 'type', 'planner', 'editor'])
                ->latest('updated_at')
                ->limit(5)
                ->get();

            return compact('counts', 'recent');
        }

        return ['counts' => [], 'recent' => collect()];
    }

    private function getRecentActivities($user)
    {
        $query = ActivityLog::query()->with('actor');

        if ($user->role === UserRole::SuperAdmin) {
            $query->latest()->limit(10);
        } elseif ($user->role === UserRole::ContentPlanner) {
            $query->where('actor_id', $user->id)
                ->orWhereHas('actor', fn ($q) => $q->whereIn('id',
                    Content::where('planner_id', $user->id)->pluck('editor_id')->filter()
                ))
                ->latest()->limit(10);
        } elseif ($user->role === UserRole::Editor) {
            $query->where('actor_id', $user->id)->latest()->limit(10);
        } elseif ($user->role === UserRole::AdminSocialMedia) {
            $campusIds = $user->campuses()->pluck('campuses.id');
            $query->whereIn('subject_type', ['content', 'link_uploads'])
                ->latest()->limit(10);
        } elseif ($user->role === UserRole::TaskForce) {
            $query->where('actor_id', $user->id)->latest()->limit(10);
        }

        return $query->get();
    }
}
