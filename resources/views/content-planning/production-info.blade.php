{{-- Info Detail Card (Kolom Kanan) --}}
<div data-workspace-region="production-info" class="border border-gray-200 rounded-xl p-3.5 bg-white shadow-sm">
    <h3 class="text-xs font-extrabold text-slate-900 mb-3 tracking-tight">Detail Produksi</h3>

    <dl class="space-y-3">
        {{-- Link Asset --}}
        <div>
            <dt class="text-[10px] text-slate-600 mb-1 font-bold">Link Asset</dt>
            <dd class="text-[11px] text-slate-900 font-semibold leading-snug break-all">
                @if ($content->assetFolderUrl())
                    <a href="{{ $content->assetFolderUrl() }}" target="_blank" rel="noopener noreferrer"
                        class="text-blue-700 hover:underline font-bold">{{ $content->asset_link }}</a>
                @else
                    <span class="text-slate-500">Belum tersedia</span>
                @endif
            </dd>
        </div>

        {{-- Lokasi Hasil --}}
        @if ($content->production_location)
            <div>
                <dt class="text-[10px] text-slate-600 mb-1 font-bold">Lokasi Hasil dalam Folder</dt>
                <dd class="text-[11px] text-slate-900 font-semibold leading-snug break-all">
                    {{ $content->production_location }}
                </dd>
            </div>
        @endif

        {{-- Link File Hasil --}}
        <div>
            <dt class="text-[10px] text-slate-600 mb-1 font-bold">Link Hasil Produksi</dt>
            <dd class="text-[11px] text-slate-900 font-semibold leading-snug break-all">
                @if ($content->production_result_url)
                    {{ $content->production_result_url }}
                @else
                    <span class="text-slate-500">Belum disimpan</span>
                @endif
            </dd>
        </div>
    </dl>

    {{-- Catatan Produksi --}}
    @if ($content->production_notes)
        <div class="mt-4 pt-3.5 border-t border-gray-200">
            <h4 class="text-xs font-extrabold text-slate-900 mb-2.5 tracking-tight">Catatan Produksi</h4>
            <div class="bg-slate-50 border border-slate-200 rounded-lg p-3">
                <p class="text-[11px] text-slate-700 leading-relaxed whitespace-pre-wrap break-words">{{ $content->production_notes }}</p>
            </div>
        </div>
    @endif
</div>
