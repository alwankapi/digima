{{-- Info Detail Card (Kolom Kanan) --}}
<div class="border border-gray-200 rounded-xl p-4 bg-white">
    <h3 class="text-sm font-bold text-slate-900 mb-3">Detail Produksi</h3>

    <dl class="space-y-3">
        {{-- Link Asset --}}
        <div>
            <dt class="text-xs text-slate-600 mb-1">Link Asset</dt>
            <dd class="text-xs text-slate-900 font-semibold leading-snug break-all">
                @if ($content->assetFolderUrl())
                    <a href="{{ $content->assetFolderUrl() }}" target="_blank" rel="noopener noreferrer"
                        class="text-blue-600 hover:underline">{{ $content->asset_link }}</a>
                @else
                    <span class="text-slate-500">Belum tersedia</span>
                @endif
            </dd>
        </div>

        {{-- Lokasi Hasil --}}
        @if ($content->production_location)
            <div>
                <dt class="text-xs text-slate-600 mb-1">Lokasi Hasil dalam Folder</dt>
                <dd class="text-xs text-slate-900 font-semibold leading-snug break-all">
                    {{ $content->production_location }}
                </dd>
            </div>
        @endif

        {{-- Link File Hasil --}}
        <div>
            <dt class="text-xs text-slate-600 mb-1">Link File Hasil Produksi</dt>
            <dd class="text-xs text-slate-900 font-semibold leading-snug break-all">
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
        <div class="mt-4 pt-4 border-t border-gray-200">
            <h4 class="text-xs font-bold text-slate-900 mb-2">Catatan Produksi</h4>
            <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-wrap break-words">{{ $content->production_notes }}</p>
        </div>
    @endif
</div>
