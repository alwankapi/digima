<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="min-w-0 lg:col-span-2">
        @include('content-planning.production-delivery')
    </div>
    <aside class="rounded-xl border border-gray-200 p-4">
        <h3 class="mb-4 text-sm font-bold text-blue-950">Informasi Review</h3>
        <dl class="space-y-4 text-sm">
            <div><dt class="mb-1 text-xs text-slate-500">Status Konten</dt><dd><x-status-badge :status="$content->editorStatus()" /></dd></div>
            <div><dt class="mb-1 text-xs text-slate-500">Editor</dt><dd>{{ $content->editor?->name ?? '—' }}</dd></div>
            <div><dt class="mb-1 text-xs text-slate-500">Deadline Produksi</dt><dd>{{ $content->production_deadline?->translatedFormat('d F Y') ?? '—' }}</dd></div>
        </dl>
    </aside>
</div>
@include('content-planning.review-history')
@if ($canSubmit)
    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4">
        <p class="text-sm text-slate-600">Baca feedback, siapkan hasil pekerjaan, lalu kirim link untuk review.</p>
        <a href="{{ route('my-tasks.edit', $content) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">{{ $submissionLabel }}</a>
    </div>
@endif
