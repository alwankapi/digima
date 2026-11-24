<?php

namespace App\Http\Controllers;

use App\ContentStatus;
use App\Events\WorkspaceUpdated;
use App\Exports\ContentExport;
use App\Exports\ContentTemplateExport;
use App\Http\Requests\ReviewContentRequest;
use App\Http\Requests\StoreContentRequest;
use App\Http\Requests\UpdateContentRequest;
use App\Imports\ContentImport;
use App\Models\ActivityLog;
use App\Models\Campus;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Platform;
use App\Models\Talent;
use App\Models\User;
use App\Notifications\ContentApproved;
use App\Notifications\ContentRevisionRequested;
use App\Notifications\EditorAssigned;
use App\PublicationSchedule;
use App\UserRole;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ContentPlanningController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'period' => ['nullable', 'in:weekly,monthly,yearly,custom'],
            'start_date' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d'],
            'end_date' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'campus' => ['nullable', 'integer', 'min:1'],
            'pillar' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', 'integer', 'min:1'],
            'section' => ['nullable', 'in:DIGIMA,Task Force,Marcom,none'],
            'platform' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:'.implode(',', array_column(ContentStatus::cases(), 'value'))],
            'editor' => ['nullable', 'integer', 'min:1'],
            'priority' => ['nullable', 'boolean'],
        ]);
        $query = Content::query()
            ->with(['campus', 'pillar', 'type', 'planner', 'editor', 'taskForce', 'platforms'])
            ->where('planner_id', $request->user()->id)
            ->latest();
        $period = $filters['period'] ?? null;
        $range = match ($period) {
            'weekly' => [today()->startOfWeek(), today()->endOfWeek()],
            'monthly' => [today()->startOfMonth(), today()->endOfMonth()],
            'yearly' => [today()->startOfYear(), today()->endOfYear()],
            'custom' => [$filters['start_date'], $filters['end_date']],
            default => null,
        };
        if ($range !== null) {
            $query->whereDate('draft_date', '>=', $range[0])->whereDate('draft_date', '<=', $range[1]);
        }
        if ($section = $filters['section'] ?? null) {
            $section === 'none' ? $query->whereNull('section') : $query->where('section', $section);
        }
        if ($platform = $filters['platform'] ?? null) {
            $query->whereHas('platforms', fn ($platforms) => $platforms->whereKey($platform));
        }
        if ($editor = $filters['editor'] ?? null) {
            $query->where('editor_id', $editor);
        }
        if (isset($filters['priority'])) {
            $query->where('is_priority', (bool) $filters['priority']);
        }
        $overdueQuery = Content::query()
            ->where('planner_id', $request->user()->id)
            ->where('production_deadline', '<', today())
            ->whereNotIn('status', [ContentStatus::Approved, ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded, ContentStatus::Canceled]);
        $overdueCount = (clone $overdueQuery)->count();
        if ($request->string('scope')->toString() === 'overdue') {
            $query->whereIn('id', $overdueQuery->select('id'));
        }
        $search = trim($request->string('search')->toString());
        if ($search !== '') {
            $query->whereLike('title', "%{$search}%");
        }
        if ($request->integer('campus') > 0) {
            $query->where('campus_id', $request->integer('campus'));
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

        return view('content-planning.index', ['title' => 'Content Planning', 'page' => 'content-planning', 'overdueCount' => $overdueCount, 'platforms' => Platform::orderBy('name')->get(), 'editors' => User::where('role', UserRole::Editor)->orderBy('name')->get(), 'contents' => $query->paginate(10)->withQueryString(), 'campuses' => Campus::orderBy('code')->get(), 'pillars' => ContentPillar::orderBy('name')->get(), 'types' => ContentType::orderBy('name')->get(), 'counts' => Content::query()->where('planner_id', $request->user()->id)->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status')]);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $query = $this->buildQuery($request);

        return Excel::download(new ContentExport($query), 'content-planning-'.now()->format('Y-m-d-His').'.xlsx');
    }

    public function exportPdf(Request $request): Response
    {
        $query = $this->buildQuery($request);
        $contents = $query->get();

        $pdf = Pdf::loadView('content-planning.pdf', [
            'contents' => $contents,
            'filters' => $this->getFilterLabels($request),
            'exported_at' => now(),
        ]);

        $pdf->setPaper('a4', 'landscape');

        return $pdf->download('content-planning-'.now()->format('Y-m-d-His').'.pdf');
    }

    public function importExcel(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:2048',
        ], [
            'file.required' => 'File Excel wajib dipilih',
            'file.mimes' => 'File harus berformat Excel (.xlsx atau .xls)',
            'file.max' => 'Ukuran file maksimal 2MB',
        ]);

        try {
            $import = new ContentImport($request->user());
            Excel::import($import, $request->file('file'));

            $successCount = $import->getSuccessCount();
            $errors = $import->getErrors();

            if ($successCount > 0 && empty($errors)) {
                return redirect()->route('content-planning.index')
                    ->with('success', "Berhasil mengimpor {$successCount} konten");
            }

            if ($successCount > 0 && ! empty($errors)) {
                $errorMessage = "Berhasil mengimpor {$successCount} konten. ".count($errors).' baris gagal: '.implode('; ', array_slice($errors, 0, 3));
                if (count($errors) > 3) {
                    $errorMessage .= '... dan '.(count($errors) - 3).' error lainnya';
                }

                return redirect()->route('content-planning.index')
                    ->with('warning', $errorMessage);
            }

            return redirect()->route('content-planning.index')
                ->with('error', 'Gagal mengimpor data: '.implode('; ', array_slice($errors, 0, 3)));
        } catch (\Exception $e) {
            return redirect()->route('content-planning.index')
                ->with('error', 'Gagal mengimpor file: '.$e->getMessage());
        }
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        return Excel::download(new ContentTemplateExport, 'template-content-planning.xlsx');
    }

    public function create(): View
    {
        $editors = User::query()
            ->where('role', UserRole::Editor)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('content-planning.form', [
            'title' => 'Buat Konten',
            'page' => 'content-planning',
            'content' => new Content(['draft_date' => now(), 'production_deadline' => now()->addWeek(), 'status' => ContentStatus::ToDo]),
            'campuses' => Campus::orderBy('code')->get(),
            'pillars' => ContentPillar::orderBy('name')->get(),
            'types' => ContentType::orderBy('name')->get(),
            'platforms' => Platform::orderBy('name')->get(),
            'talents' => Talent::with('campus')->orderBy('name')->get(),
            'editors' => $editors,
        ]);
    }

    public function store(StoreContentRequest $request): RedirectResponse
    {
        $content = new Content;
        $editorId = $request->input('editor_id');
        $section = $request->input('section');

        // Marcom cannot have editor
        if ($section === 'Marcom' && $editorId) {
            abort(422, 'Konten Marcom tidak memerlukan Editor.');
        }

        // Validate editor if provided for non-Marcom
        if ($editorId && $section !== 'Marcom') {
            $editor = User::find($editorId);
            abort_unless(
                $editor && $editor->role === UserRole::Editor && $editor->is_active,
                422,
                'Hanya akun Editor aktif yang dapat ditugaskan.'
            );
        }

        DB::transaction(fn () => $this->saveContent($content, $request));

        // Marcom workflow: set status based on publication_date
        if ($section === 'Marcom') {
            $content->status = $content->publication_date ? ContentStatus::Scheduled : ContentStatus::Done;
            $content->save();

            $this->log($request, 'marcom_created', $content);
            $this->log($request, 'marcom_forwarded_to_admin_social_media', $content);

            return redirect()->route('content-planning.index')->with('success', 'Konten Marcom berhasil dibuat.');
        }

        // If editor assigned during creation, set status to OnProgress
        if ($editorId) {
            $content->status = ContentStatus::OnProgress;
            $content->save();

            $this->log($request, 'assigned_editor', $content);
            $content->editor->notify(new EditorAssigned($content, $request->user()->name));
        }

        $this->log($request, 'created', $content);

        return redirect()->route('content-planning.index')->with('success', 'Konten berhasil dibuat.');
    }

    public function show(Content $content): View
    {
        $this->canView($content);
        $content->load(['campus', 'pillar', 'type', 'planner', 'editor', 'talent', 'platforms', 'reviewHistory.actor', 'linkUploads.platform']);
        $editors = User::query()
            ->where('role', UserRole::Editor)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('content-planning.show', [
            'title' => 'Detail Konten',
            'page' => 'content-planning',
            'content' => $content,
            'editors' => $editors,
            'activities' => ActivityLog::query()->with('actor')
                ->where('subject_type', 'content')->where('subject_id', $content->id)
                ->latest('id')->get(),
        ]);
    }

    public function edit(Content $content): View
    {
        $this->owns($content);
        $content->load(['platforms', 'talents']);

        $editors = User::query()
            ->where('role', UserRole::Editor)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('content-planning.form', [
            'title' => 'Edit Konten',
            'page' => 'content-planning',
            'content' => $content,
            'campuses' => Campus::orderBy('code')->get(),
            'pillars' => ContentPillar::orderBy('name')->get(),
            'types' => ContentType::orderBy('name')->get(),
            'platforms' => Platform::orderBy('name')->get(),
            'talents' => Talent::with('campus')->orderBy('name')->get(),
            'editors' => $editors,
        ]);
    }

    public function update(UpdateContentRequest $request, Content $content): RedirectResponse
    {
        $this->owns($content);
        DB::transaction(function () use ($content, $request): void {
            $content = Content::query()->lockForUpdate()->findOrFail($content->id);
            $this->saveContent($content, $request);
            if ($request->filled('editor_id') && (int) $request->input('editor_id') !== $content->editor_id) {
                abort_unless(in_array($content->section, ['DIGIMA', null], true), 422);
                if ($content->status === ContentStatus::ToDo) {
                    $content->status = ContentStatus::OnProgress;
                    $content->is_priority = false;
                }
                $this->assign($request, $content);
            }
            $this->log($request, 'updated', $content);
        });

        return redirect()->route('content-planning.show', $content)->with('success', 'Konten berhasil diperbarui.');
    }

    public function filmed(Request $request, Content $content): RedirectResponse
    {
        $this->owns($content);
        DB::transaction(function () use ($request, $content): void {
            $locked = Content::query()->lockForUpdate()->findOrFail($content->id);
            abort_unless(in_array($locked->section, ['DIGIMA', null], true) && $locked->status === ContentStatus::ToDo, 422);
            $locked->update(['status' => ContentStatus::Filmed, 'is_priority' => false]);
            $this->log($request, 'filmed', $locked);
        });

        return back()->with('success', 'Konten ditandai sudah syuting.');
    }

    public function priority(Request $request, Content $content): RedirectResponse
    {
        $this->owns($content);
        $validated = $request->validate(['is_priority' => ['required', 'boolean']]);

        DB::transaction(function () use ($request, $content, $validated): void {
            $locked = Content::query()->lockForUpdate()->findOrFail($content->id);
            abort_unless($locked->section !== 'Marcom' && $locked->status === ContentStatus::ToDo, 422);
            $locked->update(['is_priority' => (bool) $validated['is_priority']]);
            $this->log($request, 'updated', $locked);
        });

        return back()->with('success', 'Prioritas konten berhasil diperbarui.');
    }

    public function cancel(Request $request, Content $content): RedirectResponse
    {
        $this->owns($content);
        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:2000'],
        ], [
            'cancellation_reason.required' => 'Alasan pembatalan wajib diisi.',
            'cancellation_reason.max' => 'Alasan pembatalan maksimal 2000 karakter.',
        ]);

        DB::transaction(function () use ($request, $content, $validated): void {
            $locked = Content::query()->lockForUpdate()->findOrFail($content->id);
            $this->owns($locked);
            abort_if($locked->status === ContentStatus::Canceled, 422);
            $previousStatus = $locked->status;
            $locked->update(['status' => ContentStatus::Canceled, 'is_priority' => false]);
            $this->log($request, 'canceled', $locked, [
                'previous_status' => $previousStatus->value,
                'comment' => $validated['cancellation_reason'],
            ]);
        });

        return back()->with('success', 'Konten dibatalkan.');
    }

    public function reactivate(Request $request, Content $content): RedirectResponse
    {
        $this->owns($content);
        DB::transaction(function () use ($request, $content): void {
            $locked = Content::query()->lockForUpdate()->findOrFail($content->id);
            $this->owns($locked);
            abort_unless($locked->status === ContentStatus::Canceled, 422);
            $cancellation = ActivityLog::query()
                ->where('subject_type', 'content')->where('subject_id', $locked->id)
                ->where('action', 'canceled')->latest('id')->first();
            $status = ContentStatus::tryFrom($cancellation?->properties['previous_status'] ?? '')
                ?? ($locked->section === 'Marcom' ? ContentStatus::Done : ContentStatus::ToDo);
            abort_if($status === ContentStatus::Canceled, 422);
            $locked->update(['status' => $status]);
            $this->log($request, 'reactivated', $locked, ['status' => $status->value]);
        });

        return back()->with('success', 'Konten berhasil diaktifkan kembali.');
    }

    public function assign(Request $request, Content $content): RedirectResponse
    {
        $this->owns($content);
        abort_if($content->section === 'Marcom', 422, 'Konten Marcom tidak boleh masuk assignment Editor atau review internal.');

        abort_unless(
            in_array($content->status, [ContentStatus::Filmed, ContentStatus::OnProgress]),
            422,
            'Hanya konten dengan status Filmed atau On Progress yang dapat di-assign Editor.'
        );

        $validated = $request->validate([
            'editor_id' => ['required', 'exists:users,id'],
        ]);

        $editor = User::findOrFail($validated['editor_id']);

        abort_unless(
            $editor->role === UserRole::Editor && $editor->is_active,
            422,
            'Hanya akun Editor aktif yang dapat ditugaskan.'
        );

        $wasFilmed = $content->status === ContentStatus::Filmed;
        $oldEditorId = $content->editor_id;

        $content->editor_id = $editor->id;

        if ($wasFilmed) {
            $content->status = ContentStatus::OnProgress;
        }

        $content->save();

        $action = $oldEditorId === null ? 'assigned_editor' : 'reassigned_editor';
        $this->log($request, $action, $content);

        $editor->notify(new EditorAssigned($content, $request->user()->name));

        return redirect()->route('content-planning.show', $content)
            ->with('success', 'Editor berhasil ditugaskan.');
    }

    public function review(Request $request): View
    {
        $query = Content::query()
            ->with(['campus', 'pillar', 'type', 'planner', 'editor', 'platforms'])
            ->where('planner_id', $request->user()->id)
            ->where(fn ($query) => $query->whereNull('section')->orWhere('section', '!=', 'Marcom'))
            ->whereIn('status', [ContentStatus::ForReview, ContentStatus::Revision])
            ->latest();

        $search = trim($request->string('search')->toString());
        if ($search !== '') {
            $query->whereLike('title', "%{$search}%");
        }

        return view('content-planning.review', [
            'title' => 'Review Konten',
            'page' => 'content-planning',
            'contents' => $query->paginate(12)->withQueryString(),
        ]);
    }

    public function reviewShow(Content $content): View
    {
        $this->owns($content);
        abort_if($content->section === 'Marcom', 422, 'Konten Marcom tidak boleh masuk assignment Editor atau review internal.');
        abort_unless(
            in_array($content->status, [ContentStatus::ForReview, ContentStatus::Revision]),
            403,
            'Hanya konten dengan status For Review atau Revision yang dapat direview.'
        );

        $content->load(['campus', 'pillar', 'type', 'planner', 'editor', 'talent', 'platforms', 'reviewHistory.actor']);

        return view('content-planning.review-detail', [
            'title' => 'Review Konten',
            'page' => 'content-planning',
            'content' => $content,
        ]);
    }

    public function reviewDecision(ReviewContentRequest $request, Content $content): RedirectResponse
    {
        $this->owns($content);
        abort_if($content->section === 'Marcom', 422, 'Konten Marcom tidak boleh masuk assignment Editor atau review internal.');
        abort_unless(
            $content->status === ContentStatus::ForReview,
            422,
            'Hanya konten dengan status For Review yang dapat direview.'
        );

        $decision = $request->validated('decision');
        $action = $decision === 'approve' ? 'approved_content' : 'requested_revision';
        $message = $decision === 'approve' ? 'Konten berhasil disetujui.' : 'Revisi berhasil diminta.';

        DB::transaction(function () use ($request, $content, $decision, $action): void {
            $locked = Content::query()->lockForUpdate()->findOrFail($content->id);
            $this->owns($locked);
            abort_if($locked->section === 'Marcom', 422);
            abort_unless($locked->status === ContentStatus::ForReview, 422);
            if ($locked->revision_notes && ! $locked->reviewHistory()->where('properties->comment', $locked->revision_notes)->exists()) {
                ActivityLog::create([
                    'actor_id' => $locked->planner_id,
                    'action' => 'requested_revision',
                    'subject_type' => 'content',
                    'subject_id' => $locked->id,
                    'properties' => [
                        'content_code' => $locked->content_code,
                        'decision' => 'revise',
                        'comment' => $locked->revision_notes,
                        'legacy' => true,
                    ],
                ]);
            }
            $locked->status = $decision === 'approve' ? ContentStatus::Done : ContentStatus::Revision;
            $locked->revision_notes = $decision === 'revise' ? $request->validated('revision_notes') : null;
            if ($decision === 'revise') {
                $locked->production_uploaded = false;
            }
            $locked->save();
            ActivityLog::create([
                'actor_id' => $request->user()->id,
                'action' => $action,
                'subject_type' => 'content',
                'subject_id' => $locked->id,
                'properties' => [
                    'content_code' => $locked->content_code,
                    'decision' => $decision,
                    'comment' => $request->validated('revision_notes'),
                    'timestamp' => $request->validated('review_timestamp'),
                    'production_location' => $locked->production_location,
                    'production_result_url' => $locked->production_result_url,
                ],
            ]);
        });
        $content->refresh();

        if ($content->editor) {
            if ($decision === 'approve') {
                $content->editor->notify(
                    new ContentApproved($content, $request->user()->name)
                );
            } else {
                $content->editor->notify(
                    new ContentRevisionRequested($content, $request->user()->name, $content->revision_notes)
                );
            }
        }

        if ($decision === 'approve') {
            $admins = User::query()
                ->where('role', UserRole::AdminSocialMedia)
                ->where('is_active', true)
                ->whereNull('archived_at')
                ->where('id', '!=', $request->user()->id)
                ->whereHas('campuses', fn ($query) => $query->where('campuses.id', $content->campus_id))
                ->get();

            foreach ($admins as $admin) {
                $admin->notify(new ContentApproved($content, $request->user()->name));
            }
        }

        // Broadcast ke editor dan planner
        $userIds = [$content->planner_id];
        if ($content->editor_id) {
            $userIds[] = $content->editor_id;
        }
        WorkspaceUpdated::dispatch(
            $userIds,
            'review.decided',
            $content->id,
            [
                'decision' => $decision,
                'status' => $content->status->value,
            ]
        );

        return redirect()->route('content-planning.review')
            ->with('success', $message);
    }

    private function form(Content $content, string $title): View
    {
        return view('content-planning.form', ['title' => $title, 'page' => 'content-planning', 'content' => $content, 'campuses' => Campus::orderBy('code')->get(), 'pillars' => ContentPillar::orderBy('name')->get(), 'types' => ContentType::orderBy('name')->get(), 'platforms' => Platform::orderBy('name')->get(), 'talents' => Talent::with('campus')->orderBy('name')->get()]);
    }

    private function owns(Content $content): void
    {
        abort_unless($content->planner_id === auth()->id(), 403);
    }

    private function canView(Content $content): void
    {
        $user = auth()->user();

        abort_unless(
            $user->role === UserRole::SuperAdmin || $content->planner_id === $user->id,
            403
        );
    }

    private function saveContent(Content $content, Request $request): void
    {
        $data = $request->validated();
        $references = collect(preg_split('/\R/', $data['reference_links'] ?? ''))->map(fn (string $link): string => trim($link))->filter()->values()->all();
        $existing = $content->exists;
        $oldSection = $content->section;
        $talentIds = $content->section === 'Marcom' || ($data['section'] ?? null) === 'Marcom'
            ? []
            : array_values($data['talents'] ?? array_filter([$data['talent_id'] ?? null]));
        $content->fill(collect($data)->except(['talents', 'platforms', 'reference_links', 'is_priority', 'editor_id', 'status', ...($existing ? ['publication_date'] : [])])->all());
        $content->talent_id = $talentIds[0] ?? null;
        if ($existing && $oldSection !== 'Marcom' && $content->section === 'Marcom') {
            $content->status = $content->publication_date ? ContentStatus::Scheduled : ContentStatus::Done;
            $this->log($request, 'marcom_converted', $content);
        }
        if ($existing && array_key_exists('publication_date', $data)) {
            app(PublicationSchedule::class)->change($content, $request->user(), $data['publication_date'], true);
        }
        $content->planner_id ??= $request->user()->id;
        $content->status ??= ContentStatus::ToDo;
        $content->content_code ??= 'CNT-'.now()->format('Ymd').'-'.str_pad((string) (Content::query()->count() + 1), 4, '0', STR_PAD_LEFT);
        $content->reference_links = $references;
        $content->is_priority = $content->section !== 'Marcom' && $content->status === ContentStatus::ToDo && $request->boolean('is_priority');

        // Handle editor_id separately for new content
        if (! $content->exists && $request->filled('editor_id')) {
            $content->editor_id = $request->input('editor_id');
        }

        $content->draft_date ??= now();
        $content->production_deadline ??= $content->draft_date;
        $content->save();
        $content->platforms()->sync($data['platforms'] ?? []);
        $content->talents()->sync($talentIds);
    }

    /** @param array<string, string> $properties */
    private function log(Request $request, string $action, Content $content, array $properties = []): void
    {
        ActivityLog::create(['actor_id' => $request->user()->id, 'action' => $action, 'subject_type' => 'content', 'subject_id' => $content->id, 'properties' => ['content_code' => $content->content_code, ...$properties]]);
    }

    private function buildQuery(Request $request): Builder
    {
        $query = Content::query()
            ->with(['campus', 'pillar', 'type', 'planner', 'editor', 'taskForce', 'platforms'])
            ->where('planner_id', $request->user()->id)
            ->latest();
        $search = trim($request->string('search')->toString());
        if ($search !== '') {
            $query->whereLike('title', "%{$search}%");
        }
        if ($request->integer('campus') > 0) {
            $query->where('campus_id', $request->integer('campus'));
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
        if ($request->string('scope')->toString() === 'due-soon') {
            $query->whereNotNull('production_deadline')
                ->whereBetween('production_deadline', [now(), now()->addWeek()])
                ->whereNotIn('status', [ContentStatus::Done, ContentStatus::Canceled]);
        }
        if ($request->string('scope')->toString() === 'overdue') {
            $query->whereNotNull('production_deadline')
                ->where('production_deadline', '<', now())
                ->whereNotIn('status', [ContentStatus::Done, ContentStatus::Canceled, ContentStatus::Scheduled, ContentStatus::Uploaded]);
        }

        return $query;
    }

    private function getFilterLabels(Request $request): array
    {
        $labels = [];

        if ($search = trim($request->string('search')->toString())) {
            $labels[] = 'Pencarian: '.$search;
        }

        if ($campusId = $request->integer('campus')) {
            $campus = Campus::find($campusId);
            if ($campus) {
                $labels[] = 'Kampus: '.$campus->code;
            }
        }

        if ($pillarId = $request->integer('pillar')) {
            $pillar = ContentPillar::find($pillarId);
            if ($pillar) {
                $labels[] = 'Content Pillar: '.$pillar->name;
            }
        }

        if ($typeId = $request->integer('type')) {
            $type = ContentType::find($typeId);
            if ($type) {
                $labels[] = 'Jenis Konten: '.$type->name;
            }
        }

        if ($status = ContentStatus::tryFrom($request->string('status')->toString())) {
            $labels[] = 'Status: '.$status->label();
        }

        if ($scope = $request->string('scope')->toString()) {
            $labels[] = match ($scope) {
                'due-soon' => 'Deadline Mendekat',
                'overdue' => 'Overdue',
                default => null,
            };
        }

        return array_filter($labels);
    }
}
