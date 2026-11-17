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
    @elseif ($folderUrl = \App\GoogleDriveFile::folderUrl($content->production_result_url))
        <a href="{{ $folderUrl }}" target="_blank" rel="noopener noreferrer"
            aria-label="Buka Folder Hasil Desain di Google Drive (tab baru)"
            class="group flex flex-col gap-5 rounded-xl p-4 sm:p-6 hover:bg-sky-50/50 transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-sky-600">
            <div aria-hidden="true" class="relative isolate h-60 w-full max-w-80 self-center perspective-[900px]">
                <div class="absolute inset-x-1 bottom-3 top-12 rounded-2xl bg-[#648BA6] shadow-sm">
                    <span class="absolute -top-5 left-0 h-8 w-28 rounded-t-xl bg-[#648BA6]"></span>
                </div>
                <div class="absolute inset-x-6 bottom-8 top-10 -rotate-6 rounded-xl border border-slate-200 bg-slate-50 p-3 shadow-sm transition-transform duration-300 motion-safe:group-hover:-translate-y-4 motion-safe:group-hover:-rotate-9 motion-safe:group-focus-visible:-translate-y-4 motion-safe:group-focus-visible:-rotate-9 motion-reduce:transition-none">
                    <div class="h-16 rounded-lg bg-linear-to-br from-violet-100 to-blue-200"></div>
                </div>
                <div class="absolute inset-x-5 bottom-7 top-12 rotate-3 rounded-xl border border-blue-100 bg-white p-3 shadow-sm transition-transform duration-300 motion-safe:group-hover:-translate-y-7 motion-safe:group-hover:rotate-6 motion-safe:group-focus-visible:-translate-y-7 motion-safe:group-focus-visible:rotate-6 motion-reduce:transition-none">
                    <div class="relative h-20 overflow-hidden rounded-lg bg-linear-to-br from-sky-100 to-blue-200">
                        <span class="absolute right-5 top-3 h-5 w-5 rounded-full bg-amber-300"></span>
                        <span class="absolute -bottom-8 left-4 h-20 w-20 rotate-45 rounded-lg bg-blue-400"></span>
                        <span class="absolute -bottom-10 right-6 h-20 w-20 rotate-45 rounded-lg bg-indigo-400"></span>
                    </div>
                    <span class="mt-3 block h-1.5 w-1/2 rounded-full bg-slate-100"></span>
                </div>
                <div class="absolute inset-x-0 bottom-2 top-20 flex origin-bottom flex-col justify-between rounded-2xl border border-[#86ABC3] bg-linear-to-b from-[#C0D9E8] to-[#9DBFD5] p-5 shadow-lg shadow-slate-900/10 transition-transform duration-300 motion-safe:group-hover:rotate-x-[-12deg] motion-safe:group-focus-visible:rotate-x-[-12deg] motion-reduce:transition-none">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex h-16 w-16 items-center justify-center rounded-2xl border border-white/60 bg-white/95 p-2 shadow-sm">
                            <svg class="h-11 w-11" viewBox="0 0 48 48" aria-hidden="true">
                                <path fill="#0F9D58" d="M16 3 0 31l8 14 16-28Z" />
                                <path fill="#F4B400" d="M16 3h16l16 28H32Z" />
                                <path fill="#4285F4" d="m8 45 8-14h32l-8 14Z" />
                            </svg>
                        </span>
                        <x-icon name="asset-library" class="h-5 w-5 text-white/80" />
                    </div>
                    <div class="flex items-center justify-between gap-3 text-sky-950">
                        <span class="text-sm font-bold tracking-wide">Hasil Desain</span>
                        <span class="text-[10px] font-semibold uppercase tracking-widest">Asset Gambar</span>
                    </div>
                </div>
            </div>
            <div class="text-center">
                <p class="mt-1 text-sm text-slate-500">Kumpulan desain dan gambar hasil produksi editor.</p>
            </div>
        </a>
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
                {{ \App\GoogleDriveFile::folderUrl($content->production_result_url) ? 'Buka Folder di Google Drive' : 'Buka File' }}
            </a>
        @endif
    </div>
</div>
