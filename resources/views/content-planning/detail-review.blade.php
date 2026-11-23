<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="min-w-0 lg:col-span-2">
        @include('content-planning.production-delivery')
        <div class="mt-6 rounded-xl border border-gray-200 p-5">
            <h3 class="font-bold text-slate-900 mb-4">Informasi Review</h3>
            <dl class="space-y-4 text-sm">
                <div>
                    <dt class="text-slate-500 mb-1">Status Konten</dt>
                    <dd><x-status-badge :status="$displayStatus ?? $content->status" /></dd>
                </div>
                <div>
                    <dt class="text-slate-500 mb-1">Editor</dt>
                    <dd>{{ $content->editor?->name ?? 'Belum ditugaskan' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500 mb-1">Talent</dt>
                    <dd>{{ $content->talentNames() ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500 mb-1">Deadline Produksi</dt>
                    <dd>{{ $content->production_deadline ? $content->production_deadline->translatedFormat('d F Y, H:i') . ' WIB' : '—' }}</dd>
                </div>
            </dl>
        </div>
    </div>
    <aside class="self-start">
        @include('content-planning.review-history')
    </aside>
</div>
