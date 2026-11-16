<h3 class="mb-3 flex items-center gap-2 text-sm font-extrabold text-blue-950">
    <span class="h-4 w-1 rounded bg-blue-600"></span>
    Perencanaan Konten
</h3>
<dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
    <div class="min-w-0 rounded-lg border border-gray-200 bg-gray-50/50 p-3 sm:col-span-2 lg:col-span-3">
        <dt class="mb-2 block text-[10px] font-bold uppercase tracking-wide text-gray-500">Tema Konten</dt>
        <dd class="break-words text-xs font-semibold text-gray-900">{{ $content->title }}</dd>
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
        'Deadline Produksi' => $content->production_deadline ? $content->production_deadline->translatedFormat('d F Y, H:i') . ' WIB' : null,
        'Tanggal Publikasi' => $content->publication_date ? $content->publication_date->translatedFormat('d F Y, H:i') . ' WIB' : null,
    ] as $label => $value)
        <div class="min-w-0 rounded-lg border border-gray-200 bg-gray-50/50 p-3">
            <dt class="mb-2 block text-[10px] font-bold uppercase tracking-wide text-gray-500">{{ $label }}</dt>
            <dd class="break-words text-xs font-semibold text-gray-900">{{ $value ?: '—' }}</dd>
        </div>
    @endforeach
    <div class="rounded-lg border border-gray-200 bg-gray-50/50 p-3">
        <dt class="mb-2 block text-[10px] font-bold uppercase tracking-wide text-gray-500">Status</dt>
        <dd><span class="detail-value-chip">{{ ($displayStatus ?? $content->status)->label() }}</span></dd>
    </div>
</dl>
<h3 class="mb-3 mt-6 flex items-center gap-2 text-sm font-extrabold text-blue-950">
    <span class="h-4 w-1 rounded bg-blue-600"></span>
    Produksi
</h3>
<dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
    <div class="min-w-0 rounded-lg border border-gray-200 bg-gray-50/50 p-3 sm:col-span-2 lg:col-span-3">
        <dt class="mb-2 block text-[10px] font-bold uppercase tracking-wide text-gray-500">Brief</dt>
        <dd class="break-words whitespace-pre-wrap text-xs leading-relaxed text-gray-900">
            {{ $content->brief ?: 'Belum ada brief.' }}</dd>
    </div>
    <div class="min-w-0 rounded-lg border border-gray-200 bg-gray-50/50 p-3 sm:col-span-2 lg:col-span-3">
        <dt class="mb-2 block text-[10px] font-bold uppercase tracking-wide text-gray-500">Link Referensi</dt>
        <dd class="flex flex-col gap-2">
            @forelse ($content->reference_links ?? [] as $link)
                @if (filter_var($link, FILTER_VALIDATE_URL) &&
                        in_array(strtolower(parse_url($link, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true))
                    <a href="{{ $link }}" target="_blank" rel="noopener noreferrer"
                        class="break-all text-xs font-bold text-blue-700 hover:underline">{{ $link }}</a>
                @else
                    <span class="break-all text-xs text-gray-700">{{ $link }}</span>
                @endif
            @empty
                <span class="text-xs italic text-gray-500">Belum ada referensi.</span>
            @endforelse
        </dd>
    </div>
    <div class="min-w-0 rounded-lg border border-blue-100 bg-blue-50/50 p-4 sm:col-span-2 lg:col-span-3">
        <dt class="mb-2 block text-[10px] font-bold uppercase tracking-wide text-gray-500">LINK ASSET</dt>
        <dd class="break-all">
            @if ($content->assetFolderUrl())
                <a href="{{ $content->assetFolderUrl() }}" target="_blank" rel="noopener noreferrer"
                    class="mt-3 inline-flex text-sm font-semibold text-blue-600 hover:underline">Buka Link Asset ↗</a>
                </a>
            @else
                <p class="text-xs italic text-gray-500">{{ $content->asset_link ?: 'Belum ada link asset.' }}</p>
            @endif
        </dd>
        <p class="mt-1 text-xs text-slate-500">Pastikan link asset sudah benar sebelum submit ke
            tahap berikutnya. Link harus bisa diakses oleh tim reviewer.</p>
    </div>
    <div class="min-w-0 rounded-lg border border-blue-100 bg-blue-50/50 p-4 sm:col-span-2 lg:col-span-3">

        <dt class="mb-2 block text-[10px] font-bold uppercase tracking-wide text-gray-500">LINK HASIL EDIT</dt>
        
        @if ($resultUrl = \App\GoogleDriveFile::safeUrl($content->production_result_url))
            <a href="{{ $resultUrl }}" target="_blank" rel="noopener noreferrer"
                class="mt-3 inline-flex text-sm font-semibold text-blue-600 hover:underline">Buka Link Hasil Edit ↗</a>
        @else
            <p class="mt-3 text-sm text-slate-500">Belum ada Link Hasil Edit yang dapat dibuka.</p>
        @endif
        <p class="mt-1 text-xs text-slate-500">Output aktif untuk review. Pengiriman revisi mengganti hasil edit, bukan
            Link Asset bahan mentah.</p>
    </div>

    <div class="rounded-lg border border-gray-200 bg-gray-50/50 p-3">
        <div class="mb-2 block text-[10px] font-bold uppercase tracking-wide text-gray-500">Tanggal Syuting</div>
        <div class="text-xs font-semibold text-gray-900">
            {{ $content->shooting_date?->translatedFormat('d F Y') ?? '—' }}</div>
    </div>
    <div class="min-w-0 rounded-lg border border-gray-200 bg-gray-50/50 p-3 lg:col-span-2">
        <div class="mb-2 block text-[10px] font-bold uppercase tracking-wide text-gray-500">Catatan Produksi</div>
        <div class="text-xs font-semibold text-gray-900">
            {{ $content->production_notes ?: 'Belum ada catatan produksi.' }}</div>
    </div>
</dl>
<h3 class="mb-3 mt-6 flex items-center gap-2 text-sm font-extrabold text-blue-950">
    <span class="h-4 w-1 rounded bg-blue-600"></span>
    Link Publikasi
</h3>
<div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
    @forelse ($content->linkUploads as $linkUpload)
        <div class="min-w-0 rounded-lg border border-blue-100 bg-blue-50/50 p-4">
            <p class="mb-2 text-[10px] font-bold uppercase tracking-wide text-gray-500">{{ $linkUpload->platform?->name ?? 'Platform tidak tersedia' }}</p>
            @if (filter_var($linkUpload->link, FILTER_VALIDATE_URL) &&
                    in_array(strtolower(parse_url($linkUpload->link, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true))
                <a href="{{ $linkUpload->link }}" target="_blank" rel="noopener noreferrer"
                    class="break-all text-xs font-bold text-blue-700 hover:underline">{{ $linkUpload->link }}</a>
            @else
                <p class="break-all text-xs text-gray-700">Link publikasi tidak valid.</p>
            @endif
        </div>
    @empty
        <p class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-4 text-sm text-slate-500 sm:col-span-2 lg:col-span-3">Belum ada link publikasi.</p>
    @endforelse
</div>
