<?php

namespace App\Http\Controllers;

use App\ContentStatus;
use App\Http\Requests\UpdateProductionRequest;
use App\Models\ActivityLog;
use App\Models\Content;
use App\Notifications\ContentSubmittedForReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MyTasksController extends Controller
{
    public function index(Request $request): View
    {
        $query = Content::query()
            ->with(['campus', 'pillar', 'type', 'planner', 'platforms'])
            ->where('editor_id', $request->user()->id)
            ->where(fn ($query) => $query->whereNull('section')->orWhere('section', '!=', 'Marcom'))
            ->latest();

        $search = trim($request->string('search')->toString());
        if ($search !== '') {
            $query->whereLike('title', "%{$search}%");
        }

        if ($status = ContentStatus::tryFrom($request->string('status')->toString())) {
            $query->where('status', $status);
        }

        return view('my-tasks.index', [
            'title' => 'Tugas Saya',
            'page' => 'my-tasks',
            'contents' => $query->paginate(12)->withQueryString(),
            'counts' => Content::query()
                ->where('editor_id', $request->user()->id)
                ->where(fn ($query) => $query->whereNull('section')->orWhere('section', '!=', 'Marcom'))
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status'),
        ]);
    }

    public function show(Content $content): View
    {
        $this->owns($content);
        $content->load(['campus', 'pillar', 'type', 'planner', 'editor', 'talent', 'platforms', 'reviewHistory.actor']);

        return view('my-tasks.show', [
            'title' => 'Detail Tugas',
            'page' => 'my-tasks',
            'content' => $content,
        ]);
    }

    public function edit(Content $content): View
    {
        $this->owns($content);
        abort_unless(
            in_array($content->status, [ContentStatus::OnProgress, ContentStatus::Revision]),
            403,
            'Hanya konten dengan status On Progress atau Revision yang dapat diedit.'
        );

        $content->load(['campus', 'pillar', 'type', 'planner', 'editor', 'talent', 'platforms', 'reviewHistory.actor']);

        return view('my-tasks.edit', [
            'title' => 'Kirim Hasil Konten',
            'page' => 'my-tasks',
            'content' => $content,
        ]);
    }

    public function update(UpdateProductionRequest $request, Content $content): RedirectResponse
    {
        $this->owns($content);
        abort_unless(
            in_array($content->status, [ContentStatus::OnProgress, ContentStatus::Revision]),
            403,
            'Hanya konten dengan status On Progress atau Revision yang dapat diedit.'
        );

        DB::transaction(function () use ($request, $content): void {
            $locked = Content::query()->lockForUpdate()->findOrFail($content->id);
            $this->owns($locked);
            abort_unless(in_array($locked->status, [ContentStatus::OnProgress, ContentStatus::Revision]), 403);
            $locked->production_result_url = $request->validated('production_result_url');
            $locked->save();
            $this->log($request, 'updated_production', $locked);
            $this->sendForReview($request, $locked);
        });

        return redirect()->route('my-tasks.show', $content)
            ->with('success', 'Konten berhasil dikirim ke review.');
    }

    public function submitReview(Request $request, Content $content): RedirectResponse
    {
        $this->owns($content);

        DB::transaction(function () use ($request, $content): void {
            $locked = Content::query()->lockForUpdate()->findOrFail($content->id);
            $this->owns($locked);
            abort_unless(in_array($locked->status, [ContentStatus::OnProgress, ContentStatus::Revision]), 422,
                'Hanya konten dengan status On Progress atau Revision yang dapat dikirim ke review.');
            $this->sendForReview($request, $locked);
        });

        return redirect()->route('my-tasks.show', $content)
            ->with('success', 'Konten berhasil dikirim ke review.');
    }

    private function sendForReview(Request $request, Content $content): void
    {
        if (! $content->productionReady()) {
            throw ValidationException::withMessages([
                'production_result_url' => 'Masukkan Link File Hasil Produksi Google Drive yang valid sebelum mengirim review.',
            ]);
        }

        $content->status = ContentStatus::ForReview;
        $content->production_uploaded = true;
        $content->save();
        $this->log($request, 'submitted_for_review', $content);
        $content->planner->notify(new ContentSubmittedForReview($content, $request->user()->name));
    }

    private function owns(Content $content): void
    {
        abort_unless($content->editor_id === auth()->id(), 403);
        abort_if($content->section === 'Marcom', 403, 'Konten Marcom tidak dapat diproses melalui produksi atau review Editor.');
    }

    private function log(Request $request, string $action, Content $content): void
    {
        ActivityLog::create([
            'actor_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => 'content',
            'subject_id' => $content->id,
            'properties' => ['content_code' => $content->content_code, 'production_result_url' => $content->production_result_url, 'production_location' => $content->production_location],
        ]);
    }
}
