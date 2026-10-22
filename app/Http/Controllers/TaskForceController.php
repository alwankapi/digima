<?php

namespace App\Http\Controllers;

use App\ContentStatus;
use App\Models\ActivityLog;
use App\Models\Campus;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Platform;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TaskForceController extends Controller
{
    public function index(Request $request): View
    {
        $query = Content::query()
            ->with(['campus', 'pillar', 'type', 'taskForce', 'platforms'])
            ->where('task_force_id', $request->user()->id)
            ->where('section', 'Task Force')
            ->latest();

        $search = trim($request->string('search')->toString());
        if ($search !== '') {
            $query->whereLike('title', "%{$search}%");
        }

        if ($request->integer('campus') > 0) {
            $query->where('campus_id', $request->integer('campus'));
        }

        if ($status = ContentStatus::tryFrom($request->string('status')->toString())) {
            $query->where('status', $status);
        }

        return view('task-force.index', [
            'title' => 'Konten Jadi',
            'page' => 'finished-content',
            'contents' => $query->paginate(12)->withQueryString(),
            'campuses' => Campus::orderBy('code')->get(),
            'counts' => Content::query()
                ->where('task_force_id', $request->user()->id)
                ->where('section', 'Task Force')
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status'),
        ]);
    }

    public function create(): View
    {
        return view('task-force.create', [
            'title' => 'Kirim Konten Jadi',
            'page' => 'finished-content',
            'campuses' => Campus::orderBy('code')->get(),
            'pillars' => ContentPillar::orderBy('name')->get(),
            'types' => ContentType::orderBy('name')->get(),
            'platforms' => Platform::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'campus_id' => 'required|exists:campuses,id',
            'content_pillar_id' => 'nullable|integer|exists:content_pillars,id',
            'content_type_id' => 'nullable|integer|exists:content_types,id',
            'asset_link' => 'required|url',
            'publication_date' => 'required|date',
            'platforms' => 'nullable|array',
            'platforms.*' => 'integer|distinct|exists:platforms,id',
            'task_force_notes' => 'nullable|string|max:5000',
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $content = Content::create([
                'content_code' => $this->generateContentCode(),
                'title' => $validated['title'],
                'campus_id' => $validated['campus_id'],
                'section' => 'Task Force',
                'content_pillar_id' => $validated['content_pillar_id'] ?? null,
                'content_type_id' => $validated['content_type_id'] ?? null,
                'planner_id' => $request->user()->id, // Task Force acts as planner for their content
                'task_force_id' => $request->user()->id,
                'draft_date' => now(),
                'production_deadline' => now(),
                'asset_link' => $validated['asset_link'],
                'publication_date' => $validated['publication_date'],
                'task_force_notes' => $validated['task_force_notes'] ?? null,
                'status' => ContentStatus::Done,
            ]);

            $content->platforms()->attach($validated['platforms'] ?? []);

            ActivityLog::create([
                'actor_id' => $request->user()->id,
                'action' => 'created',
                'subject_type' => Content::class,
                'subject_id' => $content->id,
                'properties' => ['description' => 'Task Force submitted finished content'],
            ]);
        });

        return redirect()->route('task-force.index')->with('success', 'Konten jadi berhasil dikirim.');
    }

    public function show(Request $request, Content $content): View
    {
        abort_unless($content->task_force_id === $request->user()->id, 403);

        $content->load(['campus', 'pillar', 'type', 'taskForce', 'platforms', 'linkUploads.platform', 'linkUploads.uploader']);

        return view('task-force.show', [
            'title' => $content->title,
            'page' => 'finished-content',
            'content' => $content,
            'activities' => ActivityLog::where('subject_type', Content::class)
                ->where('subject_id', $content->id)
                ->with('actor')
                ->latest()
                ->get(),
        ]);
    }

    private function generateContentCode(): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');
        $prefix = "TF-{$year}{$month}";

        $lastContent = Content::where('content_code', 'like', "{$prefix}%")
            ->orderBy('content_code', 'desc')
            ->first();

        if ($lastContent) {
            $lastNumber = (int) substr($lastContent->content_code, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix.str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }
}
