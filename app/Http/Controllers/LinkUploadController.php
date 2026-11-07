<?php

namespace App\Http\Controllers;

use App\ContentStatus;
use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\LinkUpload;
use App\Models\User;
use App\Notifications\ContentScheduled;
use App\Notifications\ContentUploaded;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LinkUploadController extends Controller
{
    public function store(Request $request, Content $content): RedirectResponse
    {
        $this->authorizeAdminSocialMedia($request, $content);

        $validated = $request->validate([
            'platform_id' => 'required|exists:platforms,id',
            'link' => 'required|url:http,https|max:2048',
        ]);

        DB::transaction(function () use ($content, $validated, $request): void {
            $linkUpload = LinkUpload::create([
                'content_id' => $content->id,
                'platform_id' => $validated['platform_id'],
                'link' => $validated['link'],
                'uploaded_by' => $request->user()->id,
            ]);

            // Transition status: Done -> Scheduled (if has publication_date) -> Uploaded (on first link)
            if ($content->status === ContentStatus::Done && $content->publication_date) {
                $content->update(['status' => ContentStatus::Scheduled]);

                ActivityLog::create([
                    'actor_id' => $request->user()->id,
                    'action' => 'scheduled',
                    'subject_type' => Content::class,
                    'subject_id' => $content->id,
                    'properties' => ['description' => 'Content scheduled for publication'],
                ]);

                // Notify Content Planner and campus Admin Social Media
                $content->planner->notify(new ContentScheduled($content));

                $admins = User::query()
                    ->where('role', UserRole::AdminSocialMedia)
                    ->where('is_active', true)
                    ->whereNull('archived_at')
                    ->where('id', '!=', $request->user()->id)
                    ->whereHas('campuses', fn ($query) => $query->where('campuses.id', $content->campus_id))
                    ->get();

                foreach ($admins as $admin) {
                    $admin->notify(new ContentScheduled($content));
                }
            }

            if (in_array($content->status, [ContentStatus::Done, ContentStatus::Scheduled])) {
                $content->update(['status' => ContentStatus::Uploaded]);

                ActivityLog::create([
                    'actor_id' => $request->user()->id,
                    'action' => 'uploaded',
                    'subject_type' => Content::class,
                    'subject_id' => $content->id,
                    'properties' => ['description' => "Upload link added for platform: {$linkUpload->platform->name}"],
                ]);

                // Notify Content Planner
                $content->planner->notify(new ContentUploaded($content));
            } else {
                ActivityLog::create([
                    'actor_id' => $request->user()->id,
                    'action' => 'link_added',
                    'subject_type' => Content::class,
                    'subject_id' => $content->id,
                    'properties' => ['description' => "Additional upload link added for platform: {$linkUpload->platform->name}"],
                ]);
            }
        });

        return back()->with('success', 'Link upload berhasil ditambahkan.');
    }

    public function update(Request $request, Content $content, LinkUpload $linkUpload): RedirectResponse
    {
        $this->authorizeAdminSocialMedia($request, $content);

        abort_unless($linkUpload->content_id === $content->id, 404);

        $validated = $request->validate([
            'link' => 'required|url:http,https|max:2048',
        ]);

        DB::transaction(function () use ($linkUpload, $validated, $request, $content): void {
            $linkUpload->update([
                'link' => $validated['link'],
                'uploaded_by' => $request->user()->id,
            ]);

            ActivityLog::create([
                'actor_id' => $request->user()->id,
                'action' => 'link_updated',
                'subject_type' => Content::class,
                'subject_id' => $content->id,
                'properties' => ['description' => "Upload link updated for platform: {$linkUpload->platform->name}"],
            ]);
        });

        return back()->with('success', 'Link upload berhasil diperbarui.');
    }

    public function destroy(Request $request, Content $content, LinkUpload $linkUpload): RedirectResponse
    {
        $this->authorizeAdminSocialMedia($request, $content);

        abort_unless($linkUpload->content_id === $content->id, 404);

        DB::transaction(function () use ($linkUpload, $request, $content): void {
            $platformName = $linkUpload->platform->name;
            $linkUpload->delete();

            ActivityLog::create([
                'actor_id' => $request->user()->id,
                'action' => 'link_removed',
                'subject_type' => Content::class,
                'subject_id' => $content->id,
                'properties' => ['description' => "Upload link removed for platform: {$platformName}"],
            ]);

            // If no more links, revert to Scheduled or Done
            if ($content->linkUploads()->count() === 0) {
                $newStatus = $content->publication_date ? ContentStatus::Scheduled : ContentStatus::Done;
                $content->update(['status' => $newStatus]);

                ActivityLog::create([
                    'actor_id' => $request->user()->id,
                    'action' => 'status_reverted',
                    'subject_type' => Content::class,
                    'subject_id' => $content->id,
                    'properties' => ['description' => "Status reverted to {$newStatus->label()} - no upload links remaining"],
                ]);
            }
        });

        return back()->with('success', 'Link upload berhasil dihapus.');
    }

    private function authorizeAdminSocialMedia(Request $request, Content $content): void
    {
        $authorizedCampusIds = $request->user()->campuses()->pluck('campuses.id');
        abort_unless($authorizedCampusIds->contains($content->campus_id), 403);
        abort_unless(in_array($content->status, [ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded], true), 403, 'Link Upload hanya untuk konten publikasi.');
    }
}
