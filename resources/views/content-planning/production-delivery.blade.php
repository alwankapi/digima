{{-- Video Player Card (Kolom Kiri) --}}
<div class="border border-gray-200 rounded-xl overflow-hidden bg-white shadow-sm">
    @if ($previewUrl = $content->productionPreviewUrl())
        {{-- Video Frame dengan preview --}}
        <div class="relative pb-[56.25%] h-0 overflow-hidden bg-slate-900">
            <iframe src="{{ $previewUrl }}" class="absolute top-0 left-0 w-full h-full border-0"
                allow="autoplay; fullscreen" allowfullscreen title="Preview konten produksi">
            </iframe>
            {{-- Overlay controls (static, decorative) --}}
            <div class="absolute inset-0 pointer-events-none">
                <div class="absolute left-4 top-4 bg-white/90 backdrop-blur-sm text-blue-800 border border-white/75 rounded-md px-2 py-1.5 text-xs font-bold shadow-sm">
                    Preview
                </div>
            </div>
        </div>
    @else
        {{-- Placeholder dengan ilustrasi poster scene --}}
        <div class="relative pb-[56.25%] h-0 overflow-hidden bg-gradient-to-br from-[#DDEAF8] via-[#B9D0E6] to-[#EAF0F8]">
            {{-- Ilustrasi scene abstrak --}}
            <div class="absolute inset-0">
                {{-- Background shapes --}}
                <div class="absolute left-[5%] right-[5%] top-[12%] h-[55%] bg-gradient-to-r from-slate-50 via-[#D1E1F0] to-slate-100 rounded-md shadow-lg opacity-90"></div>
                <div class="absolute w-[20%] h-[46%] bottom-[6%] left-[40%] bg-gradient-to-r from-[#243B64] via-[#F0C5A5] to-[#243B64] rounded-t-2xl shadow-xl"
                    style="clip-path: polygon(28% 0, 65% 0, 78% 18%, 100% 100%, 0 100%, 12% 19%);">
                </div>
                {{-- Person head illustration --}}
                <div class="absolute z-10 left-[46.8%] bottom-[47%] w-[7%] h-[17%] bg-gradient-to-r from-[#C98C6E] via-[#F0C5A5] to-[#B9795D] rounded-full shadow-md"
                    style="box-shadow: 0 -5px 0 2px #27364E;">
                </div>
                
                {{-- Play button overlay --}}
                <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 z-20">
                    <div class="w-14 h-14 rounded-full bg-slate-900/90 backdrop-blur-sm border-2 border-white flex items-center justify-center shadow-xl">
                        <svg class="w-6 h-6 text-white ml-0.5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M8 5v14l11-7z"/>
                        </svg>
                    </div>
                </div>
                
                {{-- Label badge --}}
                <div class="absolute left-4 top-4 bg-white/90 backdrop-blur-sm text-blue-800 border border-white/75 rounded-md px-2 py-1.5 text-xs font-bold shadow-sm">
                    Preview Tidak Tersedia
                </div>
            </div>
        </div>
    @endif

    {{-- Caption/Info bawah video --}}
    <div class="px-3.5 py-3 text-xs text-slate-600 flex justify-between items-center gap-2 border-t border-gray-200 bg-slate-50">
        <span class="text-slate-500">{{ $previewUrl ? 'Preview siap ditonton' : 'Buka file asli jika tautan tersedia' }}</span>
        @if ($resultUrl = \App\GoogleDriveFile::safeUrl($content->production_result_url))
            <a href="{{ $resultUrl }}" target="_blank" rel="noopener noreferrer"
                class="inline-flex items-center gap-1 text-blue-700 hover:underline font-bold whitespace-nowrap">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
                Buka File
            </a>
        @endif
    </div>
</div>
