<div class="min-w-0 max-w-full break-words">
    <h3 class="text-lg font-bold text-slate-900 mb-4">Hasil Produksi Editor</h3>
    <p class="text-sm font-semibold text-slate-700 mb-2">Link Asset:</p>
    @if ($content->assetFolderUrl())
        <p class="text-sm text-blue-600 break-all mb-2">
            <a href="{{ $content->assetFolderUrl() }}" target="_blank" rel="noopener noreferrer"
                class="hover:underline">{{ $content->asset_link }}</a>
        </p>
        <p class="mb-4">
            <a class="inline-flex items-center gap-2 px-3 py-1.5 bg-white border border-gray-300 rounded-lg text-sm font-medium text-slate-700 hover:bg-gray-50 transition-colors"
                href="{{ $content->assetFolderUrl() }}" target="_blank" rel="noopener noreferrer">Buka Folder Asset</a>
        </p>
    @else
        <p class="text-xs text-slate-500 mb-4">Folder Asset belum tersedia. Pengiriman hasil cukup menggunakan link file
            hasil konten.</p>
    @endif
    @if ($content->production_location)
        <p class="text-sm mb-4"><strong class="font-semibold text-slate-700">Lokasi Hasil dalam Folder:</strong> <span
                class="text-slate-900 break-all">{{ $content->production_location }}</span></p>
    @endif

    <p class="text-sm mb-2"><strong class="font-semibold text-slate-700">Link File Hasil Produksi:</strong> <span
            class="text-slate-900">{{ $content->production_result_url ?: 'Belum disimpan.' }}</span></p>
    @if ($resultUrl = \App\GoogleDriveFile::safeUrl($content->production_result_url))
        <p class="mb-4">
            <a class="inline-flex items-center gap-2 px-3 py-1.5 bg-white border border-gray-300 rounded-lg text-sm font-medium text-slate-700 hover:bg-gray-50 transition-colors"
                href="{{ $resultUrl }}" target="_blank" rel="noopener noreferrer">Buka File Hasil di Google Drive</a>
        </p>
    @endif
    @if ($previewUrl = $content->productionPreviewUrl())
        <div class="my-6">
            <p class="text-sm font-semibold text-slate-700 mb-3">Preview Konten:</p>
            <div class="relative pb-[56.25%] h-0 overflow-hidden max-w-full">
                <iframe src="{{ $previewUrl }}" class="absolute top-0 left-0 w-full h-full border-0 rounded-lg"
                    allow="autoplay; fullscreen" allowfullscreen title="Preview konten produksi">
                </iframe>
            </div>
        </div>
    @else
        <p class="text-xs text-slate-500 mt-4">Preview tidak tersedia untuk URL hasil ini. Buka file asli jika tautan
            tersedia, atau minta Editor memperbarui link file.</p>
    @endif

    @if ($content->production_notes)
        <p class="text-sm text-slate-600 whitespace-pre-wrap break-words mt-4"><strong
                class="font-semibold text-slate-700">Catatan Produksi:</strong><br>{{ $content->production_notes }}</p>
    @endif
    <p class="text-xs text-slate-500 mt-4">Preview tersedia jika file Google Drive dibagikan kepada reviewer.</p>
</div>
