<?php

namespace App\Http\Controllers;

use App\ContentStatus;
use App\Models\Campus;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Platform;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSocialMediaController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $authorizedCampusIds = $user->campuses()->pluck('campuses.id');

        $query = Content::query()
            ->with(['campus', 'pillar', 'type', 'planner', 'editor', 'taskForce', 'platforms', 'linkUploads.platform'])
            ->whereIn('campus_id', $authorizedCampusIds)
            ->whereIn('status', [
                ContentStatus::Done->value,
                ContentStatus::Scheduled->value,
                ContentStatus::Uploaded->value,
            ])
            ->latest();

        $search = trim($request->string('search')->toString());
        if ($search !== '') {
            $query->whereLike('title', "%{$search}%");
        }

        if ($request->integer('campus') > 0 && $authorizedCampusIds->contains($request->integer('campus'))) {
            $query->where('campus_id', $request->integer('campus'));
        }

        if ($request->has('section') && in_array($request->string('section')->toString(), ['DIGIMA', 'Task Force', 'Marcom'])) {
            $query->where('section', $request->string('section')->toString());
        }

        if ($request->integer('pillar') > 0) {
            $query->where('content_pillar_id', $request->integer('pillar'));
        }

        if ($request->integer('type') > 0) {
            $query->where('content_type_id', $request->integer('type'));
        }

        if ($status = ContentStatus::tryFrom($request->string('status')->toString())) {
            $query->where('status', $status);
        }

        if ($request->boolean('overdue')) {
            $query->whereIn('status', [ContentStatus::Done, ContentStatus::Scheduled])
                ->whereDate('publication_date', '<', today());
        }

        // Filter missing upload links
        if ($request->boolean('missing_upload')) {
            $query->whereDoesntHave('linkUploads');
        }

        return view('admin-social-media.index', [
            'title' => 'Konten Publikasi',
            'page' => 'publication',
            'contents' => $query->paginate(12)->withQueryString(),
            'campuses' => Campus::whereIn('id', $authorizedCampusIds)->orderBy('code')->get(),
            'pillars' => ContentPillar::orderBy('name')->get(),
            'types' => ContentType::orderBy('name')->get(),
            'counts' => Content::query()
                ->whereIn('campus_id', $authorizedCampusIds)
                ->whereIn('status', [
                    ContentStatus::Done->value,
                    ContentStatus::Scheduled->value,
                    ContentStatus::Uploaded->value,
                ])
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status'),
            'missingUploadCount' => Content::query()
                ->whereIn('campus_id', $authorizedCampusIds)
                ->where('status', ContentStatus::Scheduled)
                ->whereDoesntHave('linkUploads')
                ->count(),
        ]);
    }

    public function show(Request $request, Content $content): View
    {
        $authorizedCampusIds = $request->user()->campuses()->pluck('campuses.id');

        abort_unless($authorizedCampusIds->contains($content->campus_id), 403);
        abort_unless(in_array($content->status, [ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded]), 403);

        $content->load(['campus', 'pillar', 'type', 'planner', 'editor', 'taskForce', 'platforms', 'linkUploads.platform', 'linkUploads.uploader']);

        return view('admin-social-media.show', [
            'title' => $content->title,
            'page' => 'publication',
            'content' => $content,
            'publicationPlatforms' => $content->platforms->isEmpty()
                ? Platform::orderBy('name')->get()
                : $content->platforms,
        ]);
    }
}
