<section data-workspace-region="detail-summary" class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 mb-4">
    <h2 class="text-2xl font-bold text-slate-900 break-words">{{ $content->title }}</h2>
    <div class="flex flex-wrap items-center gap-2 mt-3">
        <x-campus-label :campus="$content->campus" />
        <x-section-badge :section="$content->section" />
        <x-content-origin :content="$content" />
        <x-status-badge :status="$displayStatus ?? $content->status" />
        <x-priority-badge :content="$content" />
    </div>
    <div class="flex flex-wrap gap-x-6 gap-y-2 mt-4 text-sm text-slate-500">
        <span>Content Planner: <strong class="text-slate-700">{{ $content->planner?->name ?? '—' }}</strong></span>
        <span>Editor: <strong class="text-slate-700">{{ $content->editor?->name ?? 'Belum ditugaskan' }}</strong></span>
        <span>Deadline Produksi: <strong class="text-slate-700">{{ $content->production_deadline ? $content->production_deadline->translatedFormat('d F Y, H:i') . ' WIB' : '—' }}</strong></span>
    </div>
</section>
