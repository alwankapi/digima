{{-- Video Player Card (Kolom Kiri) --}}
<div class="border border-gray-200 rounded-xl overflow-hidden bg-white">
    @if ($previewUrl = $content->productionPreviewUrl())
        {{-- Video Frame dengan preview --}}
        <div class="relative pb-[56.25%] h-0 overflow-hidden bg-slate-100">
            <iframe src="{{ $previewUrl }}" class="absolute top-0 left-0 w-full h-full border-0"
                allow="autoplay; fullscreen" allowfullscreen title="Preview konten produksi">
            </iframe>
        </div>
    @else
        {{-- Placeholder jika tidak ada preview --}}
        <div class="relative pb-[56.25%] h-0 overflow-hidden bg-gradient-to-br from-slate-100 to-slate-200">
            <div class="absolute inset-0 flex flex-col items-center justify-center">
                <div class="w-14 h-14 rounded-full bg-blue-50 flex items-center justify-center mb-3">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <p class="text-sm font-semibold text-slate-700">Preview Tidak Tersedia</p>
                <p class="text-xs text-slate-500 mt-1 px-4 text-center">Buka file asli jika tautan tersedia</p>
            </div>
        </div>
    @endif

    {{-- Caption/Info bawah video --}}
    <div class="px-4 py-3 text-xs text-slate-600 flex justify-between items-center gap-2 border-t border-gray-200">
        <span>Preview tersedia jika file dibagikan kepada reviewer</span>
        @if ($resultUrl = \App\GoogleDriveFile::safeUrl($content->production_result_url))
            <a href="{{ $resultUrl }}" target="_blank" rel="noopener noreferrer"
                class="text-blue-600 hover:underline font-medium whitespace-nowrap">Buka File</a>
        @endif
    </div>
</div>
