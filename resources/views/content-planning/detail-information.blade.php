<h3 class="text-sm font-bold text-slate-900 mb-3">Perencanaan Konten</h3>
<dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
    <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:col-span-2 lg:col-span-3">
        <dt class="text-xs font-semibold text-slate-500 mb-2">Tema Konten</dt>
        <dd class="text-sm font-semibold text-slate-800 break-words">{{ $content->title }}</dd>
    </div>
    @foreach ([
        'Kampus' => $content->campus?->name,
        'Bagian' => $content->section ?? 'DIGIMA',
        'Content Pillar' => $content->pillar?->name,
        'Jenis Konten' => $content->type?->name,
        'Platform' => $content->platforms->pluck('name')->join(', '),
        'Talent' => $content->talent?->name,
        'Editor' => $content->editor?->name ?? 'Belum ditugaskan',
        'Content Planner' => $content->planner?->name,
        'Tanggal Draft' => $content->draft_date?->translatedFormat('d F Y'),
        'Deadline Produksi' => $content->production_deadline?->translatedFormat('d F Y'),
        'Tanggal Publikasi' => $content->publication_date?->translatedFormat('d F Y'),
    ] as $label => $value)
        <div class="min-w-0 rounded-lg border border-gray-100 bg-gray-50 p-3">
            <dt class="text-xs font-semibold text-slate-500 mb-2">{{ $label }}</dt>
            <dd class="text-sm font-semibold text-slate-800 break-words">{{ $value ?: '—' }}</dd>
        </div>
    @endforeach
    <div class="rounded-lg border border-gray-100 bg-gray-50 p-3">
        <dt class="text-xs font-semibold text-slate-500 mb-2">Status</dt>
        <dd><x-status-badge :status="$content->status" /></dd>
    </div>
</dl>
<h3 class="text-sm font-bold text-slate-900 mt-6 mb-3">Produksi</h3>
<dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
    <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:col-span-2 lg:col-span-3">
        <dt class="text-xs font-semibold text-slate-500 mb-2">Brief</dt>
        <dd class="text-sm text-slate-700 whitespace-pre-wrap break-words">{{ $content->brief ?: 'Belum ada brief.' }}</dd>
    </div>
    <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:col-span-2 lg:col-span-3">
        <dt class="text-xs font-semibold text-slate-500 mb-2">Link Referensi</dt>
        <dd class="flex flex-col gap-2 text-sm">
            @forelse ($content->reference_links ?? [] as $link)
                @if (filter_var($link, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($link, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true))
                    <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline break-all">{{ $link }}</a>
                @else
                    <span class="text-slate-600 break-all">{{ $link }}</span>
                @endif
            @empty
                <span class="text-slate-500">Belum ada referensi.</span>
            @endforelse
        </dd>
    </div>
    <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 sm:col-span-2 lg:col-span-3">
        <dt class="text-xs font-semibold text-slate-500 mb-2">Link Asset</dt>
        <dd class="text-sm break-all">
            @if ($content->assetFolderUrl())
                <a href="{{ $content->assetFolderUrl() }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline">{{ $content->asset_link }}</a>
            @else
                <span class="text-slate-500">{{ $content->asset_link ?: 'Belum ada link asset.' }}</span>
            @endif
        </dd>
    </div>
    <div class="rounded-lg border border-gray-100 bg-gray-50 p-3">
        <dt class="text-xs font-semibold text-slate-500 mb-2">Tanggal Syuting</dt>
        <dd class="text-sm text-slate-700">{{ $content->shooting_date?->translatedFormat('d F Y') ?? '—' }}</dd>
    </div>
    <div class="rounded-lg border border-gray-100 bg-gray-50 p-3 lg:col-span-2">
        <dt class="text-xs font-semibold text-slate-500 mb-2">Catatan Produksi</dt>
        <dd class="text-sm text-slate-700 whitespace-pre-wrap break-words">{{ $content->production_notes ?: 'Belum ada catatan produksi.' }}</dd>
    </div>
</dl>
